<?php

/**
 * ARJ Space CRM - single login page (Super Admin / Branch Manager / Sales Executive).
 * Super Admin -> `admin` table (username or email).  BM / SE -> `users` table (email).
 * Sets the same session keys the CRM uses: admin_auth / bm_user_id / se_user_id.
 */
require_once __DIR__ . '/pro/session.php';
crm_session_start(null);
require_once __DIR__ . '/config.php';
if (!($conn instanceof mysqli)) {
    http_response_code(500);
    exit('Database connection failed.');
}
mysqli_set_charset($conn, 'utf8mb4');
mysqli_report(MYSQLI_REPORT_OFF);

function login_fetch(mysqli $c, string $sql, string $types, ...$p): ?array
{
    $st = $c->prepare($sql);
    if (!$st) return null;
    $st->bind_param($types, ...$p);
    $st->execute();
    $r = $st->get_result();
    $row = $r ? $r->fetch_assoc() : null;
    $st->close();
    return $row ?: null;
}
function login_fetch_all(mysqli $c, string $sql, string $types, ...$p): array
{
    $st = $c->prepare($sql);
    if (!$st) return [];
    $st->bind_param($types, ...$p);
    $st->execute();
    $r = $st->get_result();
    $out = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
    $st->close();
    return $out;
}
function login_exec(mysqli $c, string $sql, string $types, ...$p): void
{
    $st = $c->prepare($sql);
    if (!$st) return;
    $st->bind_param($types, ...$p);
    $st->execute();
    $st->close();
}
function password_ok(string $given, string $stored): bool
{
    if ($stored === '') return false;
    if (password_verify($given, $stored)) return true;
    return !preg_match('/^\$2[aby]\$|^\$argon2/', $stored) && hash_equals($stored, $given);   // legacy plain-text password
}

$newTok = null;
function login_busy(): bool { return !empty($_SESSION['admin_auth']['id']) || !empty($_SESSION['bm_user_id']) || !empty($_SESSION['se_user_id']); }
function login_token(mysqli $c, string $kind, int $uid): string { $t = bin2hex(random_bytes(16)); $sa = (int)($_SESSION['admin_auth']['id'] ?? 0);   // tied to the Super Admin of this browser: SA logout closes it
    login_exec($c, "INSERT INTO view_sessions (token,user_id,sa_id,kind,via,last_seen,expires_at) VALUES (?,?,?,?,'login',NOW(),DATE_ADD(NOW(), INTERVAL 30 DAY))", 'siis', $t, $uid, $sa, $kind); return $t; }
$msg = (string)($_GET['msg'] ?? '');
if (empty($_SESSION['login_csrf'])) {
    $_SESSION['login_csrf'] = bin2hex(random_bytes(16));
}

// already logged in -> go to the CRM
if (!empty($_SESSION['admin_auth']['id']) || !empty($_SESSION['bm_user_id']) || !empty($_SESSION['se_user_id'])) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && empty($_GET['another'])) {
        header('Location: pro/index.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = trim((string)($_POST['username'] ?? ''));
    $pw = (string)($_POST['password'] ?? '');
    $locked = ($_SESSION['login_lock_until'] ?? 0) > time();
    if (!hash_equals($_SESSION['login_csrf'], (string)($_POST['csrf'] ?? ''))) {
        $msg = 'Session expired. Please try again.';
    } elseif ($locked) {
        $msg = 'Too many wrong attempts. Please wait a minute and try again.';
    } elseif ($id === '' || $pw === '') {
        $msg = 'Please enter your email / username and password.';
    } else {
        $ok = false;
        // 1) Super Admin
        $adm = login_fetch($conn, "SELECT id, username, email, password FROM admin WHERE username=? OR email=? LIMIT 1", 'ss', $id, $id);
        if ($adm && password_ok($pw, (string)$adm['password'])) {
            if (login_busy() && !(!empty($_SESSION['admin_auth']['id']) && (int)$_SESSION['admin_auth']['id'] === (int)$adm['id'])) {
                $newTok = login_token($conn, 'admin', (int)$adm['id']);   // somebody else is already logged in in this browser -> this login gets its own tab-session
            } else {
                session_regenerate_id(true);
                unset($_SESSION['pro_as'], $_SESSION['bm_user_id'], $_SESSION['se_user_id']);
                $_SESSION['admin_auth'] = ['id' => (int)$adm['id'], 'username' => $adm['username'], 'email' => $adm['email']];
            }
            if (!preg_match('/^\$2[aby]\$/', (string)$adm['password'])) {
                login_exec($conn, "UPDATE admin SET password=? WHERE id=?", 'si', password_hash($pw, PASSWORD_DEFAULT), (int)$adm['id']);
            }
            login_exec($conn, "UPDATE admin SET last_login=NOW() WHERE id=?", 'i', (int)$adm['id']);
            $ok = true;
        } else {
            // 2) Branch Manager / Sales Executive
            $cands = login_fetch_all($conn, "SELECT id, full_name, email, password, role, status, manager_id, account_status, blocked_until, is_deleted FROM users WHERE (email=? OR username=? OR employee_code=?) ORDER BY is_deleted ASC, id ASC", 'sss', $id, $id, $id);
            foreach ($cands as $u) {
                if (!password_ok($pw, (string)$u['password'])) continue;
                $role = strtolower(trim((string)$u['role']));
                $isBM = (strpos($role, 'branch') !== false);
                $isSE = (strpos($role, 'sales') !== false);
                if ((int)$u['is_deleted'] === 1) {
                    $msg = 'This account has been removed. Contact the administrator.';
                    continue;
                }
                if (!$isBM && !$isSE) {
                    $msg = 'This login is only for Super Admin, Branch Manager or Sales Executive.';
                    continue;
                }
                if (strcasecmp((string)$u['status'], 'Approve') !== 0) {
                    $msg = 'Your account is not approved by the administrator.';
                    continue;
                }
                if (($u['account_status'] ?? 'active') === 'inactive' || (($u['account_status'] ?? '') === 'blocked' && (empty($u['blocked_until']) || strtotime((string)$u['blocked_until']) > time()))) {
                    $msg = 'Your account is inactive or blocked. Contact the administrator.';
                    continue;
                }
                $sameUser = empty($_SESSION['admin_auth']['id']) && (int)($_SESSION[$isBM ? 'bm_user_id' : 'se_user_id'] ?? 0) === (int)$u['id'];
                if (login_busy() && !$sameUser) {
                    $newTok = login_token($conn, 'user', (int)$u['id']);
                } else {
                    session_regenerate_id(true);
                    unset($_SESSION['admin_auth'], $_SESSION['pro_as'], $_SESSION['bm_user_id'], $_SESSION['se_user_id'], $_SESSION['se_original_bm_id']);
                    $_SESSION[$isBM ? 'bm_user_id' : 'se_user_id'] = (int)$u['id'];
                }
                if (!preg_match('/^\$2[aby]\$/', (string)$u['password'])) {
                    login_exec($conn, "UPDATE users SET password=? WHERE id=?", 'si', password_hash($pw, PASSWORD_DEFAULT), (int)$u['id']);
                }
                login_exec($conn, "UPDATE users SET last_login=NOW() WHERE id=?", 'i', (int)$u['id']);
                login_exec($conn, "INSERT IGNORE INTO user_login_logs (user_id, login_date, login_time) VALUES (?, CURDATE(), NOW())", 'i', (int)$u['id']);
                $ok = true;
                $msg = '';
                break;
            }
        }
        if ($ok) {
            unset($_SESSION['login_fail'], $_SESSION['login_lock_until']);
            header('Location: pro/index.php' . ($newTok ? '?_v=' . $newTok : ''));
            exit;
        }
        if ($msg === '') {
            $msg = 'Invalid email / username or password.';
        }
        $_SESSION['login_fail'] = (int)($_SESSION['login_fail'] ?? 0) + 1;
        if ($_SESSION['login_fail'] >= 5) {
            $_SESSION['login_lock_until'] = time() + 60;
            $_SESSION['login_fail'] = 0;
        }
        usleep(400000);
    }
}
$company = 'ARJ Space CRM';
if ($r = @$conn->query("SELECT svalue FROM crm_settings WHERE skey='company.name' LIMIT 1")) {
    if ($x = $r->fetch_row()) {
        $company = $x[0] ?: $company;
    }
}
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Login | <?= $h($company) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        *{box-sizing:border-box}body{margin:0;font-family:Inter,"Segoe UI",Roboto,Arial,sans-serif;font-size:14px;color:#1f2937;min-height:100vh;display:flex}
        .hero{flex:1.1;background:linear-gradient(135deg,#312e81 0%,#4f46e5 45%,#0ea5e9 100%);color:#fff;display:flex;flex-direction:column;justify-content:center;padding:60px;position:relative;overflow:hidden}
        .hero:before,.hero:after{content:"";position:absolute;border-radius:50%;background:rgba(255,255,255,.08)}.hero:before{width:420px;height:420px;right:-120px;top:-120px}.hero:after{width:300px;height:300px;left:-90px;bottom:-90px}
        .hero .lg{width:56px;height:56px;border-radius:14px;background:#fff;color:#4f46e5;display:flex;align-items:center;justify-content:center;font-size:26px;margin-bottom:22px;position:relative}
        .hero h2{font-size:34px;line-height:1.2;margin:0 0 12px;position:relative}.hero p{opacity:.9;max-width:460px;margin:0 0 26px;position:relative;line-height:1.6}
        .hero ul{list-style:none;padding:0;margin:0;position:relative}.hero li{margin:10px 0;display:flex;gap:10px;align-items:center}.hero li i{width:30px;height:30px;border-radius:8px;background:rgba(255,255,255,.18);display:flex;align-items:center;justify-content:center}
        .pane{flex:.9;display:flex;align-items:center;justify-content:center;padding:30px;background:#f3f4f8}
        .box{width:100%;max-width:400px;background:#fff;border-radius:14px;padding:34px;box-shadow:0 20px 50px rgba(30,41,59,.15)}
        .box h1{margin:0 0 4px;font-size:24px}.box .s{margin:0 0 22px;color:#6b7280}
        label{display:block;font-weight:600;margin:14px 0 6px;color:#4b5563}.ip{position:relative}.ip i{position:absolute;left:13px;top:13px;color:#9ca3af}
        input{width:100%;padding:11px 12px 11px 38px;border:1px solid #d1d5db;border-radius:8px;font:inherit}input:focus{outline:0;border-color:#4f46e5;box-shadow:0 0 0 3px rgba(79,70,229,.18)}
        button{margin-top:22px;width:100%;padding:12px;background:#4f46e5;color:#fff;border:0;border-radius:8px;font:inherit;font-weight:600;cursor:pointer;display:flex;gap:8px;justify-content:center;align-items:center}button:hover{background:#4338ca}
        .err{background:#fee2e2;color:#991b1b;border-radius:8px;padding:10px 12px;margin-bottom:6px}.foot{text-align:center;color:#9ca3af;margin-top:18px;font-size:12px}
        .eye{position:absolute;right:12px;top:12px;left:auto!important;cursor:pointer}
        @media(max-width:860px){.hero{display:none}.pane{flex:1}}
    </style>
</head>

<body>
    <section class="hero">
        <div class="lg"><i class="fa-solid fa-building-columns"></i></div>
        <h2><?= $h($company) ?></h2>
        <p>One place for leads, follow-ups, site visits, bookings, attendance and your whole team - built for real estate sales.</p>
        <ul>
            <li><i class="fa-solid fa-bullseye"></i> Leads from every portal in one list</li>
            <li><i class="fa-solid fa-location-dot"></i> Location-based attendance</li>
            <li><i class="fa-brands fa-whatsapp"></i> Automatic WhatsApp messages</li>
            <li><i class="fa-solid fa-chart-line"></i> Live dashboards and reports</li>
        </ul>
    </section>
    <section class="pane">
        <form class="box" method="post" autocomplete="on">
            <h1>Welcome back</h1>
            <p class="s">Sign in as Super Admin, Branch Manager or Sales Executive</p>
            <?php if ($msg !== ''): ?><div class="err"><i class="fa-solid fa-circle-exclamation"></i> <?= $h($msg) ?></div><?php endif; ?>
            <input type="hidden" name="csrf" value="<?= $h($_SESSION['login_csrf']) ?>">
            <label for="u">Email / Username</label><div class="ip"><i class="fa-regular fa-user"></i><input id="u" name="username" type="text" autocomplete="username" required autofocus value="<?= $h($_POST['username'] ?? '') ?>"></div>
            <label for="p">Password</label><div class="ip"><i class="fa-solid fa-lock"></i><input id="p" name="password" type="password" autocomplete="current-password" required><i class="fa-regular fa-eye eye" onclick="var p=document.getElementById('p');p.type=p.type==='password'?'text':'password'"></i></div>
            <button type="submit"><i class="fa-solid fa-right-to-bracket"></i> Login</button>
            <div class="foot">&copy; <?= date('Y') ?> <?= $h($company) ?></div>
        </form>
    </section>
</body>

</html>

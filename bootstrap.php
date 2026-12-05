<?php
/**
 * CRM PRO - shared bootstrap.
 * Re-uses the existing CRM database connection ($conn from ../config.php)
 * and the three existing login sessions (admin_auth / bm_user_id / se_user_id).
 */
if (PHP_VERSION_ID < 80100) { http_response_code(500); exit('CRM Pro needs PHP 8.1 or newer.'); }
define('PRO_DIR', __DIR__);
define('PRO_ROOT', is_file(dirname(__DIR__) . '/config.php') ? dirname(__DIR__) : __DIR__);
define('PRO_STORAGE', __DIR__ . '/storage');

if (!isset($conn) || !($conn instanceof mysqli)) {
    $cfg = getenv('CRM_CONFIG_FILE') ?: PRO_ROOT . '/config.php';
    require_once $cfg;
}
mysqli_report(MYSQLI_REPORT_OFF);
mysqli_set_charset($conn, 'utf8mb4');
$GLOBALS['conn'] = $conn;
require_once PRO_DIR . '/session.php';
$GLOBALS['CRM_VIEW'] = null;
$__vt = crm_view_token();
crm_session_start($__vt);
if ($__vt) {   // second login / Super-Admin "Login Dashboard" tab: own session cookie, valid until its owner logs out
    $vs = $conn->query("SELECT v.user_id, v.kind, v.sa_id, v.via, u.role, a.username FROM view_sessions v LEFT JOIN users u ON u.id=v.user_id AND v.kind='user' AND u.is_deleted=0 LEFT JOIN admin a ON a.id=v.user_id AND v.kind='admin' WHERE v.token='" . $conn->real_escape_string($__vt) . "' AND v.expires_at>NOW() LIMIT 1");
    $vr = $vs ? $vs->fetch_assoc() : null;
    if (!$vr || ($vr['kind'] === 'user' && $vr['role'] === null) || ($vr['kind'] === 'admin' && $vr['username'] === null)) { $_SESSION = []; http_response_code(401); echo '<div style="font:14px Arial;padding:40px;text-align:center"><h2>This session has ended</h2><p>It was closed (logged out). Please close this tab and log in again.</p></div>'; exit; }
    unset($_SESSION['admin_auth'], $_SESSION['bm_user_id'], $_SESSION['se_user_id']);
    if ($vr['kind'] === 'admin') $_SESSION['admin_auth'] = ['id' => (int)$vr['user_id'], 'username' => (string)$vr['username']];
    else $_SESSION[(stripos((string)$vr['role'], 'branch') !== false) ? 'bm_user_id' : 'se_user_id'] = (int)$vr['user_id'];
    $_SESSION['_view_token'] = $__vt; $_SESSION['_view_sa'] = ($vr['via'] === 'view') ? max(1, (int)$vr['sa_id']) : 0; $GLOBALS['CRM_VIEW'] = $__vt;
    $conn->query("UPDATE view_sessions SET last_seen=NOW(), expires_at=DATE_ADD(NOW(), INTERVAL 30 DAY) WHERE token='" . $conn->real_escape_string($__vt) . "'");
}

foreach (['helpers','Auth','Rbac','Activity','Notify','CustomFields','Leads','Theme','Crud','Excel','Layout','Inventory','Backup','Distribution','Gsheets','Masters','Integrations','Charts','Pending','Xlsx'] as $f) {
    require_once PRO_DIR . "/lib/$f.php";
}
set_exception_handler(function ($e) {
    log_error($e->getMessage(), $e->getFile() . ':' . $e->getLine());
    if (is_ajax()) { json_out(['ok' => false, 'msg' => 'Server error. It has been logged.'], 500); }
    http_response_code(500);
    echo '<div style="font:12px Arial;padding:20px">Something went wrong. The error has been logged (Admin &rarr; Activity Log &rarr; Errors).</div>';
});

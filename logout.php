<?php
// Normal logout. If the Super Admin logs out, every "Login Dashboard" tab opened by that Super Admin is closed too.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/pro/session.php';
crm_session_start(null);
if (!empty($_SESSION['admin_auth']['id']) && isset($conn) && $conn instanceof mysqli) { $conn->query("DELETE FROM view_sessions WHERE sa_id=" . (int)$_SESSION['admin_auth']['id']); }
$_SESSION = [];
if (ini_get('session.use_cookies')) { $p = session_get_cookie_params(); setcookie(session_name(), '', time() - 3600, $p['path'] ?: '/', $p['domain'] ?? '', !empty($p['secure']), true); }
@session_destroy();
header('Location: index.php?msg=' . urlencode('You have been logged out.')); exit;

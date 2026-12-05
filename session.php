<?php
/**
 * One place that starts the CRM session.
 * - own session folder + 7 day lifetime (shared-hosting cleaners no longer log people out after ~24 min)
 * - "view" sessions: the Super Admin opens a BM / SE dashboard in a NEW TAB with its own session cookie,
 *   so Super Admin, BM and SE stay logged in side by side until the Super Admin logs out.
 */
function crm_view_token(): ?string {
    $t = (string)($_GET['_v'] ?? $_POST['_v'] ?? ($_SERVER['HTTP_X_CRM_VIEW'] ?? ''));
    return preg_match('/^[a-f0-9]{32}$/', $t) ? $t : null;
}
function crm_session_start(?string $viewToken = null): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $dir = __DIR__ . '/storage/sessions';
    if (!is_dir($dir)) { @mkdir($dir, 0700, true); }
    if (is_dir($dir) && !is_file("$dir/.htaccess")) { @file_put_contents("$dir/.htaccess", "Require all denied\nDeny from all\n"); }
    if (is_dir($dir) && is_writable($dir)) { @session_save_path($dir); }
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    @ini_set('session.gc_maxlifetime', '604800'); @ini_set('session.gc_probability', '1'); @ini_set('session.gc_divisor', '200');
    @ini_set('session.cookie_httponly', '1'); @ini_set('session.use_strict_mode', '1'); @ini_set('session.cookie_samesite', 'Lax');
    @ini_set('session.cookie_lifetime', '604800'); if ($secure) { @ini_set('session.cookie_secure', '1'); }
    if ($viewToken) { session_name('CRMV' . substr($viewToken, 0, 16)); }
    session_start();
}

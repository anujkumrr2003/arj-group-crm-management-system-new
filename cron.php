<?php
/**
 * Background jobs. Run every 5 minutes:
 *   every 5 minutes:  php /path/to/pro/cron.php
 * or via URL: https://yourdomain/pro/cron.php?key=<cron key shown in README / settings 'cron.key'>
 */
$cli = (PHP_SAPI === 'cli');
if (!$cli) { header('Content-Type: text/plain'); }
require __DIR__ . '/bootstrap.php';
if (!$cli) {
    $key = setting('cron.key'); if ($key === '') { $key = bin2hex(random_bytes(12)); set_setting('cron.key', $key); }
    if (!hash_equals($key, (string)($_GET['key'] ?? ''))) { http_response_code(403); exit("Forbidden\n"); }
}
$lock = fopen(PRO_STORAGE . '/tmp/cron.lock', 'c'); if (!flock($lock, LOCK_EX | LOCK_NB)) { exit("Already running\n"); }
$out = [];
$run = function (string $name, callable $f) use (&$out) { try { $out[$name] = $f(); } catch (Throwable $e) { log_error("cron $name: " . $e->getMessage()); $out[$name] = 'ERROR ' . $e->getMessage(); } };
$run('api_sync', fn() => Integrations::runDue());
$run('auto_distribution', fn() => Distribution::run());
$run('hold_release', fn() => Inventory::releaseExpiredHolds());
$run('wa_queue', fn() => Whatsapp::queueVisitReminders());
$run('wa_timed', fn() => Whatsapp::timed());
$run('wa_send', fn() => Whatsapp::sendDue(60));
$run('followup_due', function () { $n = 0; foreach (rows("SELECT f.id, f.user_id, f.lead_id, f.due_at, l.full_name FROM followups f JOIN crm_leads l ON l.id=f.lead_id WHERE f.status='pending' AND f.is_deleted=0 AND f.due_at<=DATE_ADD(NOW(), INTERVAL 15 MINUTE) AND f.due_at>DATE_SUB(NOW(), INTERVAL 1 DAY) AND f.user_id>0 AND NOT EXISTS (SELECT 1 FROM notifications n WHERE n.type='followup_due' AND n.link=CONCAT('index.php?p=followups&a=view&id=', f.id))") as $f) { Notify::user((int)$f['user_id'], 'followup_due', 'Follow-up due: ' . $f['full_name'], fmt_dt($f['due_at']), 'index.php?p=followups&a=view&id=' . $f['id']); $n++; } return $n; });
$run('payment_due', function () { $n = 0; foreach (rows("SELECT s.id, s.due_date, s.amount, b.client_name, b.id bid, b.sold_by FROM payment_schedule s JOIN bookings b ON b.id=s.booking_id WHERE s.status<>'Paid' AND s.is_deleted=0 AND b.status='Booked' AND s.due_date<=DATE_ADD(CURDATE(), INTERVAL 3 DAY)") as $s) { $link = 'index.php?p=collections&a=detail&id=' . $s['bid'] . '&s=' . $s['id'] . '&d=' . date('Ymd'); if (val("SELECT COUNT(*) FROM notifications WHERE type='payment_due' AND link=?", [$link])) continue; $t = 'Payment due ' . fmt_d($s['due_date']) . ': ' . $s['client_name']; Notify::sa('payment_due', $t, money($s['amount']), $link); if ($s['sold_by']) Notify::user((int)$s['sold_by'], 'payment_due', $t, money($s['amount']), $link); $n++; } return $n; });
$run('attendance_missing', function () { if (date('H:i') < '11:30') return 0; $n = 0; foreach (rows("SELECT u.id, u.full_name FROM users u WHERE u.is_deleted=0 AND u.status='Approve' AND u.account_status='active' AND NOT EXISTS (SELECT 1 FROM attendance_days a WHERE a.user_id=u.id AND a.att_date=CURDATE()) AND NOT EXISTS (SELECT 1 FROM notifications x WHERE x.type='attendance_missing' AND x.recipient_id=u.id AND DATE(x.created_at)=CURDATE())") as $u) { if (Attendance::isHoliday(date('Y-m-d'), null) || date('N') == 7) break; Notify::user((int)$u['id'], 'attendance_missing', 'You have not marked attendance today', null, 'index.php?p=attendance'); $n++; } return $n; });
$run('gsheets', function () { $n = 0; foreach (rows("SELECT * FROM gsheet_config WHERE is_active=1 AND (last_sync_at IS NULL OR last_sync_at<DATE_SUB(NOW(), INTERVAL interval_minutes MINUTE))") as $g) { if ($g['direction'] !== 'export') Gsheets::import($g['module']); if ($g['direction'] !== 'import') Gsheets::export($g['module']); $n++; } return $n; });
$run('auto_backup', function () { $last = val("SELECT MAX(created_at) FROM backup_log WHERE action='backup' AND kind='auto'"); if ($last && strtotime($last) > time() - 86400) return 'skip'; $b = Backup::create('auto'); $files = array_filter(Backup::list(), fn($f) => strpos($f['name'], '_auto') !== false); foreach (array_slice(array_values($files), 14) as $old) @unlink(Backup::dir() . '/' . $old['name']); return $b ? $b['name'] : 'failed'; });
foreach ($out as $k => $v) echo "$k: " . (is_array($v) ? json_encode($v) : $v) . "\n";

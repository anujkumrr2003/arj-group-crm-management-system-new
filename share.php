<?php
// PUBLIC client presentation (no login). Security: unguessable token, expiry, active flag, view tracking.
putenv('CRM_PUBLIC=1');
if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
require_once __DIR__ . '/bootstrap.php';
$t = preg_replace('/[^a-f0-9]/', '', (string)($_GET['t'] ?? ''));
$l = strlen($t) === 32 ? row("SELECT * FROM share_links WHERE token=? AND is_active=1 AND (expires_at IS NULL OR expires_at>NOW())", [$t]) : null;
header('X-Robots-Tag: noindex'); header('Referrer-Policy: no-referrer');
if (!$l) { http_response_code(404); echo '<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1"><body style="font-family:Arial;text-align:center;padding:60px"><h2>This link has expired or is not available.</h2><p>Please contact your property advisor for a new link.</p>'; exit; }
if (empty($_SESSION['viewed_' . $t])) { $_SESSION['viewed_' . $t] = 1; q("UPDATE share_links SET views=views+1, last_viewed_at=NOW() WHERE id=?", [$l['id']]); q("INSERT INTO share_link_views (link_id,ip,user_agent) VALUES (?,?,?)", [$l['id'], client_ip(), substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250)]); }
$ids = implode(',', array_map('intval', explode(',', $l['project_ids']))); $ps = rows("SELECT p.*, (SELECT COUNT(*) FROM inventory_units i WHERE i.project_id=p.id AND i.is_deleted=0 AND i.status='Available') avail FROM projects p WHERE p.id IN ($ids) AND p.is_deleted=0"); $c = Theme::get(); $prim = preg_match('/^#[0-9a-f]{6}$/i', $c['primary']) ? $c['primary'] : '#2563eb';
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= e($l['title']) ?></title><meta name="robots" content="noindex">
<style>body{font-family:Arial,Helvetica,sans-serif;font-size:14px;margin:0;background:#f1f5f9;color:#1e293b}header{background:<?= e($prim) ?>;color:#fff;padding:16px 20px}h1{margin:0;font-size:20px}.wrap{max-width:980px;margin:0 auto;padding:14px}.card{background:#fff;border-radius:4px;margin-bottom:14px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,.1)}.card h2{margin:0;padding:12px 16px;border-bottom:1px solid #e2e8f0;font-size:17px}.body{padding:14px 16px}.imgs{display:flex;gap:6px;overflow:auto;padding:10px 16px 0}.imgs img{height:150px;border-radius:3px}dl{display:grid;grid-template-columns:140px 1fr;gap:5px 10px;margin:0}dt{color:#64748b}dd{margin:0}.ct{background:#fff;border-radius:4px;padding:14px 16px;border-left:4px solid <?= e($prim) ?>}@media(max-width:600px){dl{grid-template-columns:1fr}}@media print{header{background:#fff;color:#000}.noprint{display:none}}</style></head><body>
<header><h1><?= e($l['title']) ?></h1><small><?= e(setting('company.name')) ?></small></header><div class="wrap">
<?php foreach ($ps as $p): $imgs = json_decode((string)$p['images'], true) ?: []; ?>
<div class="card"><h2><?= e($p['name']) ?></h2><?php if ($imgs): ?><div class="imgs"><?php foreach (array_slice($imgs, 0, 6) as $im): ?><img loading="lazy" alt="" src="<?= e(base_url($im)) ?>"><?php endforeach; ?></div><?php endif; ?>
<div class="body"><dl><dt>Builder</dt><dd><?= e($p['builder']) ?></dd><dt>Location</dt><dd><?= e(trim($p['location'] . ', ' . $p['city'], ', ')) ?></dd><dt>Property type</dt><dd><?= e($p['property_types']) ?></dd><dt>Area / size</dt><dd><?= e($p['area_range']) ?></dd>
<?php if ($l['show_price'] && $p['price_from']): ?><dt>Price</dt><dd>&#8377; <?= e(money($p['price_from'])) ?> - <?= e(money($p['price_to'])) ?></dd><?php endif; ?>
<dt>Amenities</dt><dd><?= e($p['amenities']) ?></dd><dt>Possession</dt><dd><?= e(fmt_d($p['possession_date'])) ?></dd>
<?php if ($l['show_availability']): ?><dt>Availability</dt><dd><?= (int)$p['avail'] ?> unit(s) available</dd><?php endif; ?>
<?php if ($p['map_url']): ?><dt>Map</dt><dd><a href="<?= e($p['map_url']) ?>" target="_blank" rel="noopener">View on Google Maps</a></dd><?php endif; ?></dl><?php if ($p['description']): ?><p><?= nl2br(e($p['description'])) ?></p><?php endif; ?></div></div>
<?php endforeach; if ($l['show_contact'] && ($l['contact_name'] || $l['contact_phone'])): ?><div class="ct"><b>Contact:</b> <?= e($l['contact_name']) ?> &nbsp; <a href="tel:<?= e($l['contact_phone']) ?>"><?= e($l['contact_phone']) ?></a></div><?php endif; ?>
<p class="noprint" style="text-align:center"><button onclick="window.print()" style="padding:8px 16px">Download / Print PDF</button></p></div><?php if (!empty($_GET['print'])): ?><script>window.print()</script><?php endif; ?></body></html>

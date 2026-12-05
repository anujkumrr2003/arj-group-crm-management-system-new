<?php
require __DIR__ . '/bootstrap.php';
if ((string)($_GET['p'] ?? '') === 'login') { header('Location: ../index.php'); exit; }
Auth::require();
$p = preg_replace('/[^a-z_]/', '', (string)getv('p', 'dashboard'));
$file = PRO_DIR . "/pages/$p.php";
if (is_file($file)) { require $file; exit; }
if (Crud::def($p)) { Crud::dispatch($p); exit; }
http_response_code(404); Layout::header('Not found'); echo '<div class="alert err">Page not found.</div>'; Layout::footer();

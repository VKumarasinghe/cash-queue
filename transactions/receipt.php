<?php
// Serves a receipt only to the user who owns the transaction (uploads/ is blocked from direct access)
require_once __DIR__ . '/../includes/auth.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT receipt_path FROM transactions WHERE id = ? AND user_id = ?');
$st->execute([$id, user_id()]);
$file = $st->fetchColumn();
$path = $file ? UPLOAD_DIR . basename($file) : '';
if (!$file || !is_file($path)) { http_response_code(404); die('Receipt not found.'); }
header('Content-Type: ' . (new finfo(FILEINFO_MIME_TYPE))->file($path));
header('X-Content-Type-Options: nosniff');
readfile($path);

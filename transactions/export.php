<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$q = array_map('strval', array_intersect_key($_GET, array_flip(['q','type','category_id','date_from','date_to','sort','dir'])));
$rows = transaction_pipeline(load_transactions(user_id()), $q);   // only this user's rows

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="cash-queue-transactions-' . date('Ymd') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");   // UTF-8 BOM so Excel opens it correctly
fputcsv($out, ['ID','Date','Type','Title','Category','Amount','Currency','Payment Method','Description']);
foreach ($rows as $r) {
    // prefix risky cells to prevent CSV/formula injection in Excel
    $safe = fn($v) => (is_string($v) && $v !== '' && strpos('=+-@', $v[0]) !== false) ? "'" . $v : $v;
    fputcsv($out, [$r['id'], $r['transaction_date'], $r['type'], $safe($r['title']), $r['category_name'] ?? '', $r['amount'],
        $r['currency'], $r['payment_method'], $safe((string)$r['description'])]);
}
fclose($out);

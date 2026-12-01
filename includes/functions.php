<?php
// Reusable helper functions

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }   // XSS protection
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path): void { header('Location: ' . url($path)); exit; }

// ---------- Flash messages ----------
function flash(string $type, string $message): void { $_SESSION['flash'][] = ['type' => $type, 'message' => $message]; }

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">'; }
function csrf_verify(): void
{
    $t = $_POST['csrf_token'] ?? '';
    if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(419);
        die('Invalid or expired form token. Go back, refresh the page and try again.');
    }
}

// ---------- Formatting ----------
function money($amount, string $currency = 'LKR'): string
{
    $symbol = CURRENCIES[$currency] ?? $currency . ' ';
    $neg = $amount < 0 ? '-' : '';
    return $neg . $symbol . ' ' . number_format(abs((float)$amount), 2);
}
function clean(string $key, string $method = 'POST'): string
{
    $src = $method === 'POST' ? $_POST : $_GET;
    return trim((string)($src[$key] ?? ''));
}
function valid_date(string $d): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}
function valid_amount($v): bool { return is_numeric($v) && (float)$v > 0 && (float)$v < 1000000000000; }

// ---------- Data access helpers (always filtered by user_id) ----------
function load_transactions(int $userId): array
{
    $st = db()->prepare('SELECT t.*, c.name AS category_name FROM transactions t
        LEFT JOIN categories c ON c.id = t.category_id
        WHERE t.user_id = ? ORDER BY t.transaction_date DESC, t.id DESC');
    $st->execute([$userId]);
    return $st->fetchAll();                       // PHP indexed array (dynamic list) of rows
}

function load_categories(int $userId, ?string $type = null): array
{
    $sql = 'SELECT * FROM categories WHERE (user_id IS NULL OR user_id = ?)';
    $params = [$userId];
    if ($type) { $sql .= ' AND type = ?'; $params[] = $type; }
    $st = db()->prepare($sql . ' ORDER BY is_default DESC, name');
    $st->execute($params);
    return $st->fetchAll();
}

/** Is this category usable by the user for this transaction type? */
function category_allowed(int $userId, int $catId, string $type): bool
{
    $st = db()->prepare('SELECT id FROM categories WHERE id = ? AND type = ? AND (user_id IS NULL OR user_id = ?)');
    $st->execute([$catId, $type, $userId]);
    return (bool)$st->fetch();
}

/** Validate & store an uploaded receipt. Returns [path|null, error|null]. */
function handle_receipt(): array
{
    if (empty($_FILES['receipt']['name']) || $_FILES['receipt']['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
    $f = $_FILES['receipt'];
    if ($f['error'] !== UPLOAD_ERR_OK) return [null, 'Receipt upload failed.'];
    if ($f['size'] > 2 * 1024 * 1024) return [null, 'Receipt must be 2MB or smaller.'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
    if (!isset($allowed[$mime])) return [null, 'Receipt must be a JPG, PNG or PDF file.'];
    $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $name)) return [null, 'Could not save receipt.'];
    return [$name, null];
}

/** Validate POST data. Returns [data, errors]. */
function validate_transaction(int $uid): array
{
    $errors = [];
    $d = [
        'type' => clean('type'), 'title' => clean('title'), 'amount' => clean('amount'),
        'currency' => clean('currency'), 'transaction_date' => clean('transaction_date'),
        'payment_method' => clean('payment_method'), 'description' => clean('description'),
        'category_id' => clean('category_id'),
    ];
    if (!in_array($d['type'], TX_TYPES, true)) $errors[] = 'Invalid transaction type.';
    if ($d['title'] === '' || mb_strlen($d['title']) > 120) $errors[] = 'Title is required (max 120 characters).';
    if (!valid_amount($d['amount'])) $errors[] = 'Amount must be a positive number.';
    if (!isset(CURRENCIES[$d['currency']])) $errors[] = 'Invalid currency.';
    if (!valid_date($d['transaction_date'])) $errors[] = 'Enter a valid date.';
    if (!in_array($d['payment_method'], PAYMENT_METHODS, true)) $errors[] = 'Invalid payment method.';
    if (mb_strlen($d['description']) > 1000) $errors[] = 'Description is too long.';
    if ($d['type'] === 'Transfer') {
        $d['category_id'] = null;
    } elseif (!in_array($d['type'], TX_TYPES, true) || !ctype_digit($d['category_id']) || !category_allowed($uid, (int)$d['category_id'], $d['type'])) {
        $errors[] = 'Choose a valid category.';
    }
    return [$d, $errors];
}

/**
 * Applies the Filter -> Search -> Sort pipeline using the custom algorithms.
 * Used by transactions/index.php and transactions/export.php so both show the same data.
 */
function transaction_pipeline(array $all, array $q): array
{
    $list = TransactionFilter::apply($all, [                       // Algorithm 6: filtering
        'type' => $q['type'] ?? '', 'category_id' => $q['category_id'] ?? '',
        'date_from' => $q['date_from'] ?? '', 'date_to' => $q['date_to'] ?? '',
    ]);
    $term = trim($q['q'] ?? '');
    if ($term !== '') {                                            // Algorithm 4: linear search
        if (preg_match('/^#?(\d+)$/', $term, $m) && str_starts_with($term, '#')) {
            $hit = TransactionSearch::byId($list, (int)$m[1]);     // "#12" searches by ID
            $list = $hit ? [$hit] : [];
        } else {
            $list = TransactionSearch::byTitle($list, $term);
        }
    }
    $sort = ($q['sort'] ?? 'date') === 'amount' ? 'amount' : 'transaction_date';
    $dir = ($q['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
    return BubbleSort::sort($list, $sort, $dir);                   // Algorithm 5: bubble sort
}

// Fallback so the app also runs on PHP builds without the mbstring extension (WAMP has it enabled by default)
if (!function_exists('mb_strlen')) {
    function mb_strlen($s, $enc = null) { return preg_match_all('/./us', (string)$s); }
}

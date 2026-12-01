<?php
// Session-based authentication. Include this on every private page.
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

function is_logged_in(): bool { return !empty($_SESSION['user_id']); }
function user_id(): int { return (int)($_SESSION['user_id'] ?? 0); }

function require_login(): void
{
    if (!is_logged_in()) {
        flash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
}
function require_guest(): void { if (is_logged_in()) redirect('dashboard/index.php'); }

function current_user(): array
{
    static $u = null;
    if ($u === null) {
        $st = db()->prepare('SELECT id, full_name, email, created_at FROM users WHERE id = ?');
        $st->execute([user_id()]);
        $u = $st->fetch();
        if (!$u) { session_destroy(); redirect('login.php'); }
    }
    return $u;
}

function login_user(int $id): void
{
    session_regenerate_id(true);       // prevents session fixation
    $_SESSION['user_id'] = $id;
}

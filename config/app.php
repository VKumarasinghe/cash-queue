<?php
// Application settings
define('APP_NAME', 'Cash Queue');
define('APP_TAGLINE', 'Take Control. Track Every Rupee.');
define('BASE_URL', '/cash-queue');                 // URL path of the project
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_PATH . '/uploads/receipts/');
define('DEFAULT_CURRENCY', 'LKR');
const CURRENCIES = ['LKR' => 'Rs.', 'USD' => '$', 'EUR' => '€'];
const PAYMENT_METHODS = ['Cash', 'Debit Card', 'Credit Card', 'Bank Transfer', 'Digital Wallet'];
const TX_TYPES = ['Income', 'Expense', 'Transfer'];

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
date_default_timezone_set('Asia/Colombo');

// Load all data structure / algorithm classes
foreach (['TransactionSearch','BubbleSort','TransactionFilter','ExpenseCalculator','BudgetMonitor','TransactionStack','ReminderQueue'] as $c) {
    require_once ROOT_PATH . "/algorithms/$c.php";
}

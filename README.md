# Cash Queue – Personal Finance Management System
**Take Control. Track Every Rupee.**

Full-stack web app built for the NIBM Higher Diploma in Software Engineering – *Programming Data Structures and Algorithms I* coursework.

## Description
Cash Queue lets individuals manage income, expenses, budgets, savings goals, bill reminders and reports. Data structures and algorithms are written by hand (no built-in sort/search) and are used directly by the application.

## Objectives
- Implement and apply core data structures (dynamic list, stack, queue).
- Implement 8 algorithms with real business purpose.
- Deliver a secure, professional fintech-style UI.
- Propose and implement two new functionalities.

## Features
User registration/login/logout, profile and password change · Dashboard (balance, income, expenses, monthly savings, budget, charts, recent transactions, upcoming bills) · Transaction CRUD with receipt upload · Search, filter, sort, CSV export · Default + custom categories · Monthly and category budgets with warnings · Savings goals with contributions · Daily/monthly/yearly reports (Chart.js) · Bill reminders · Multi-currency (LKR default, USD, EUR – never mixed in totals; Transfers are excluded from income/expense).

## Technology stack
HTML5, CSS3, JavaScript, Bootstrap 5, Bootstrap Icons, Chart.js · PHP 8+ (plain, PDO) · MySQL · WAMP, VS Code, Git/GitHub.

## Data structures
| # | Structure | File | Used for |
|---|-----------|------|----------|
| 1 | Array / dynamic list | all pages | Holds transaction collections for processing |
| 2 | **Stack** (LIFO) | `algorithms/TransactionStack.php` | Undo deleted transactions |
| 3 | **Queue** (FIFO) | `algorithms/ReminderQueue.php` | Upcoming bill reminders |

## Algorithms
| # | Algorithm | File | Complexity |
|---|-----------|------|-----------|
| 4 | Linear Search | `TransactionSearch.php` | O(n) |
| 5 | Bubble Sort (optimized) | `BubbleSort.php` | Best O(n), avg/worst O(n²) |
| 6 | Filtering | `TransactionFilter.php` | O(n) |
| 7 | Summation | `ExpenseCalculator.php` | O(n) |
| 8 | Budget Comparison | `BudgetMonitor.php` | O(n + b) |

## Two proposed new functionalities
1. **Intelligent Budget Monitoring System** – sums monthly expenses, compares with budget, computes utilization %, warns at 80% and 100%, flags categories over budget. (`BudgetMonitor.php`, Budgets page, Dashboard alert.) Example: budget Rs. 50,000, spent Rs. 43,000 → 86% used, Rs. 7,000 remaining, warning.
2. **Transaction Recovery System using Stack** – deleting pushes the transaction onto a stack (persisted in `deleted_transactions`); Undo pops the latest and restores it after checking ownership. (`TransactionStack.php`, "Recovery Stack" panel on the Transactions page.)

## Database setup
1. Start WAMP, open phpMyAdmin → **Import** → choose `database/cash_queue.sql` → Go. (Creates `cash_queue_db`, all tables and default categories.)
2. Check `config/database.php` (default: user `root`, empty password).

## Installation
1. Copy the `cash-queue` folder into `C:\wamp64\www\`.
2. Import the database (above). Make sure PHP 8+ and extensions `pdo_mysql`, `fileinfo` are enabled (default in WAMP).
3. Open **http://localhost/cash-queue/** → Register → start using it.
4. If you use a different folder/URL, change `BASE_URL` in `config/app.php`.

Internet is needed for the Bootstrap/Chart.js CDN files.

## Security
PDO prepared statements · `password_hash`/`password_verify` · session regeneration on login · CSRF tokens on every POST form · output escaping (`htmlspecialchars`) · every query filtered by `user_id` · receipts validated (type/size), stored with random names, blocked from direct URL access and served only to the owner · CSV formula-injection protection.

## Screenshots
Add screenshots here (Dashboard, Transactions, Budgets, Reports).

## Future improvements
Subcategories, live currency conversion, email/SMS reminders, recurring transactions, merge/quick sort for large lists, pagination in SQL, dark mode.

## Notes / trade-offs
Subcategories were skipped (marked "if time allows"). Budgets and savings are LKR-only to avoid mixing currencies. Never commit real credentials or `uploads/receipts/*` (covered by `.gitignore`).

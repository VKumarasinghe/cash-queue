# Test Report (executed with an automated curl script against PHP 8.3 + MariaDB 10.11)

| # | Scenario | Result |
|---|----------|--------|
| 1 | Register new user | PASS |
| 2 | Login valid | PASS |
| 3 | Reject invalid credentials | PASS |
| 4 | Add income | PASS |
| 5 | Add expense (LKR, USD, Transfer) | PASS |
| 6 | Edit transaction | PASS |
| 7 | Delete transaction (pushed on stack) | PASS |
| 8 | Undo restores in LIFO order; stack empties | PASS |
| 9 | Search by title (case-insensitive) and #ID | PASS |
| 10 | Bubble sort by amount ascending | PASS |
| 11 | Filter by category | PASS |
| 12 | Totals: income 120,000; expenses 46,000; balance 74,000 (USD and Transfer excluded) | PASS |
| 13 | Budget: 92% warning, category exceeded alert | PASS |
| 14 | Reminders; queue serves earliest due first | PASS |
| 15 | CSV export (own records only; other user's CSV is empty) | PASS |
| 16 | User B cannot edit, delete, undo or see User A's data | PASS |
| + | CSRF token missing → HTTP 419; XSS payload escaped; password change; savings; categories | PASS |

Not tested: browser rendering of Chart.js (needs internet/CDN) and receipt file upload through a real browser.

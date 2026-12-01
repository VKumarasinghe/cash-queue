# Cash Queue – Viva Guide (simple English)

**1. What is Cash Queue?** A web application that helps a person record income and expenses, set budgets, save for goals and see reports about their money.

**2. What problem does it solve?** People often do not know where their money goes. Cash Queue shows spending clearly and warns them before they overspend.

**3. Why this project?** Money management is something everyone needs, and it has real uses for stacks, queues, searching, sorting and calculations.

**4. What is a data structure?** A way of organising data in memory so we can use it efficiently (for example array, stack, queue).

**5. Why an array / dynamic list?** Transactions grow and shrink. A PHP array keeps them in order, lets me loop through them, and is the base for the stack, queue, search and sort.

**6. What is a Stack?** A pile where we only add and remove at the top. Methods: push, pop, peek, isEmpty, size. I use it for Undo delete.

**7. What is a Queue?** A line where items enter at the back and leave from the front. Methods: enqueue, dequeue, front, isEmpty, size. I use it for bill reminders: the earliest due bill is served first.

**8. FIFO and LIFO?** FIFO = First In, First Out (queue, like a line at a bank). LIFO = Last In, First Out (stack, like a pile of plates: the last plate placed is the first removed). Delete A, then delete B → Undo brings back B first.

**9. Linear Search?** Check each item one by one from the start until it matches. I use it to search transaction titles (or `#ID`). Time O(n).

**10. Bubble Sort?** Compare neighbouring items and swap them if they are in the wrong order; repeat until no swaps. I use it to sort by amount/date and to sort reminders by due date. I added a "swapped" flag so a sorted list finishes in one pass.

**11. Time complexity?** How the running time grows when the amount of data (n) grows.

**12. O(n) and O(n²)?** O(n): time grows in step with n (100 items → about 100 steps). O(n²): time grows with n squared (100 items → about 10,000 steps), like Bubble Sort's nested loops.

**13. How does budget monitoring work?** (New feature 1) Get this month's expenses → add them up → compare with the budget → utilization = spent ÷ budget × 100 → remaining = budget − spent. 80% or more = Warning, 100% or more = Exceeded. Example: 50,000 budget, 43,000 spent = 86%, 7,000 left, warning.

**14. How does transaction recovery work?** (New feature 2) On delete, the transaction is copied to the `deleted_transactions` table and its ID is pushed on the stack; then it is removed from `transactions`. On Undo, I pop the top ID, check the `user_id` matches the logged-in user, insert the transaction back and remove it from the recovery table. The stack is rebuilt from the database, so it survives logout.

**15. The two new functionalities?** (1) Intelligent Budget Monitoring System. (2) Transaction Recovery System using Stack.

**16. Security measures?** Password hashing, prepared statements (SQL injection), CSRF tokens, output escaping (XSS), session login with session ID regeneration, every record tied to `user_id` (users cannot see each other's data), upload validation, CSV injection protection.

**Extra – other algorithms:** Filtering (keep items matching category/date/type, O(n)); Summation (loop and add totals, O(n)); Budget comparison (compare spent vs limit, O(n)).

**Extra – why custom algorithms?** The coursework requires showing that I understand them, so I wrote them by hand instead of using `usort()` or `array_search()`.

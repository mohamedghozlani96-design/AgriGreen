# In-App Budget Notifications

The Front Office notification bell is available to signed-in agricultural users. Its JSON endpoint always uses the authenticated session user ID; callers cannot choose a user ID. Mark-one and mark-all requests use the session CSRF token, and marking a notification read is scoped to both its ID and owner.

Budget status comes from `BudgetModel` and `BudgetRules`. Expense create, update, and delete reconcile the affected month (both old and new months for date changes). The personal budget dashboard and login also reconcile the current budget status.

`notifications` stores each alert. `budget_notification_states` stores the last status and per-threshold cycle counters. A page refresh does not create duplicates. If spending drops below a threshold and later crosses it again, a new notification is created for that new crossing. If a change jumps across multiple thresholds, each crossed threshold is recorded. Exactly 100% remains critical; only a value above 100% is exceeded.

Both tables are installed idempotently by `php tools/setup.php install` and by the existing database auto-migration. The integration test `php tests/test-notifications-db.php` creates temporary rows inside a transaction and rolls them back.

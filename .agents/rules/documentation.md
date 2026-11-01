# Documentation & Maintenance Rule for WorkSync System

Every AI agent working in this project MUST:
1. System Name: The system is named **WorkSync**.
2. Update `SYSTEM_DOCUMENTATION.md` whenever features, endpoints, columns, or workflows are added or modified.
3. Append an entry to `CHANGELOG.md` for all non-trivial changes, fixes, and features.
4. Ensure `database_migration_v2.php` and `modules/db_connect.php` are updated for any schema change.
5. Ensure all database operations respect tenant isolation with `acc_no = ?` / `branch_id = ?`.
6. Ensure all modals have `z-[100]` and backdrops `z-[90]` to prevent sidebar obstruction.

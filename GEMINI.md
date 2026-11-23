# Agent Guidelines for WorkSync System

## System Identity
- **System Name:** WorkSync
- **Repository:** `time-lintech`
- **Application Scope:** Enterprise Shift Attendance & Workforce Management Platform with GPS Geofencing.

---

## CRITICAL DIRECTIVE: Mandatory Documentation Maintenance

Every AI coding agent operating in this repository **MUST** adhere to the following documentation rule at all times:

1. **Document All Code Changes & Features**:
   - Whenever any new feature, bug fix, API change, UI adjustment, or database schema modification is implemented, the agent **MUST immediately update [`SYSTEM_DOCUMENTATION.md`](./SYSTEM_DOCUMENTATION.md)**.
   - The agent **MUST also add a concise entry to [`CHANGELOG.md`](./CHANGELOG.md)** detailing what was added, changed, or fixed.
   - Do not complete a task without verifying that the documentation reflects the new state of the code.

2. **Schema & Migration Integrity**:
   - Any new table or column must be added to both:
     - [`database_migration_v2.php`](./database_migration_v2.php)
     - The auto-migration verification engine in [`modules/db_connect.php`](./modules/db_connect.php)
   - Document the newly added columns/tables in the [Database Schema section of `SYSTEM_DOCUMENTATION.md`](./SYSTEM_DOCUMENTATION.md#3-database-schema--relationships).

3. **Multi-Tenant Branch Isolation**:
   - All queries that touch `users`, `attendance_shift`, or related tables must be explicitly scoped to `acc_no = ?` (or `branch_id = ?`) using the authenticated session's branch ID.

4. **Modal Layering Standard**:
   - The global sidebar uses `z-50` and the header navbar uses `z-40`.
   - All modals must be set to `z-[100]` and their backdrops to `z-[90]` (or higher) to prevent sidebar overlap.

5. **API Standards**:
   - Maintain the standard JSON response format:
     ```json
     { "success": true, "data": { ... }, "error": null }
     ```
   - When an API endpoint or action parameter is added or modified, update the [API Endpoints Reference in `SYSTEM_DOCUMENTATION.md`](./SYSTEM_DOCUMENTATION.md#6-api-endpoints-reference).

6. **Mandatory Git Commit & Push**:
   - Always commit all changes with a descriptive commit message and push to the remote repository after completing any feature, UI adjustment, or bug fix.
   - Every agent task lifecycle must conclude with staging (`git add .`), committing, and pushing (`git push origin main` or the active working branch).


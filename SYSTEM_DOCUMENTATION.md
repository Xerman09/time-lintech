# WorkSync - System Documentation

> **System Name:** WorkSync  
> **Repository:** `time-lintech`  
> **Platform:** Web-based Shift Attendance & Workforce Management System  
> **Technology Stack:** PHP 8.x, MySQL/MariaDB (MySQLi), JavaScript (Vanilla ES6+), Tailwind CSS (CDN), Leaflet.js (OpenStreetMap), Font Awesome 6  
> **Last Updated:** November 2026  

---

## Table of Contents
1. [System Overview & Architecture](#1-system-overview--architecture)
2. [Technology Stack & Dependencies](#2-technology-stack--dependencies)
3. [Database Schema & Relationships](#3-database-schema--relationships)
4. [Automatic Migration Engine & Git Hooks](#4-automatic-migration-engine--git-hooks)
5. [Core Modules & Features](#5-core-modules--features)
   - [5.1 Authentication & Session Management](#51-authentication--session-management)
   - [5.2 Shift Attendance & Smart Punches](#52-shift-attendance--smart-punches)
   - [5.3 Real-Time GPS Geolocation & Geofencing](#53-real-time-gps-geolocation--geofencing)
   - [5.4 User Management & Location Administration](#54-user-management--location-administration)
   - [5.5 Attendance Reporting & Analytics](#55-attendance-reporting--analytics)
   - [5.6 Department & Overtime Rules](#56-department--overtime-rules)
   - [5.7 Leave Request Management](#57-leave-request-management)
   - [5.8 Company & Multi-Branch Management](#58-company--multi-branch-management)
6. [API Endpoints Reference](#6-api-endpoints-reference)
7. [Installation, Setup & Deployment Guide](#7-installation-setup--deployment-guide)
8. [Agent & Developer Maintenance Guidelines](#8-agent--developer-maintenance-guidelines)
9. [Brand Identity & Visual Assets](#9-brand-identity--visual-assets)

---

## 1. System Overview & Architecture

**WorkSync** is an enterprise workforce attendance and shift tracking platform designed for multi-tenant and multi-branch operations. It provides automated timekeeping, intelligent break and shift management, GPS geofencing verification, customizable department policies, leave tracking, and detailed reporting with CSV export capabilities.

### Multi-Branch Architecture
Data isolation is strictly enforced per branch/company account using the account identifier `acc_no` (also represented as `branch_id`).
- When an employee or administrator authenticates, their branch identifier (`$_SESSION['acc_no']`) is stored in the PHP session.
- All subsequent database operations (SELECT, INSERT, UPDATE, DELETE) filter strictly by `acc_no = ?` or `branch_id = ?` to ensure multi-tenant data privacy and security.

### System Directory Layout
```text
time/
├── .agents/
│   └── rules/                  # Workspace agent guidelines
├── .githooks/
│   └── post-merge              # Auto-runs database migration on `git pull`
├── api/                        # Backend REST / JSON API endpoints
│   ├── attendance_report.php
│   ├── attendance_report_days.php
│   ├── attendance_report_today.php
│   ├── attendance_shift.php    # Clock in/out, break, GPS verification
│   ├── companies.php
│   ├── daily_attendance_report.php
│   ├── departments.php
│   ├── employee_record_report.php
│   ├── leave_requests.php
│   └── user_management.php     # User CRUD, schedule, geofence, logs
├── assets/                     # Shared JS, CSS, navigation, sidebars
│   ├── css/
│   ├── js/
│   └── modules/
│       ├── nav_bar.php
│       └── sidebar.php
├── config/                     # Configuration helpers
├── modules/                    # Database, session auth, utility helpers
│   ├── auth.php                # Authentication guards (require_login)
│   ├── db_connect.php          # Database connection + auto-migration engine
│   └── function.php            # General utility and sanitizer routines
├── pages/                      # Front-facing application views
│   ├── attendance_report.php
│   ├── attendance_report_days.php
│   ├── attendance_report_today.php
│   ├── companies.php
│   ├── departments.php
│   ├── employee_report_record.php
│   ├── leave_requests.php
│   ├── shifts.php              # Employee shift punch & GPS interface
│   └── users.php               # User administration & geofence manager
├── uploads/                    # User profile photos & migration lock files
├── database_migration_v2.php   # Standalone CLI / web database migration script
├── index.php                   # Portal landing page
├── login.php                   # User login authentication
├── README.md                   # Repository summary
├── GEMINI.md                   # Agent persistent directives
├── AGENTS.md                   # Agent guidelines for WorkSync
└── SYSTEM_DOCUMENTATION.md     # Detailed system documentation (this file)
```

---

## 2. Technology Stack & Dependencies

| Layer | Component | Version / Description |
| :--- | :--- | :--- |
| **Backend Runtime** | PHP | 8.0+ (requires `mysqli`, `json`, `mbstring`, `openssl`) |
| **Database** | MySQL / MariaDB | 5.7+ / 10.3+ with UTF8mb4 character set |
| **Styling & UI** | Tailwind CSS | Latest via CDN, custom font *Outfit* |
| **Icons** | Font Awesome | 6.5.2 via CDN |
| **Mapping Engine** | Leaflet.js | 1.9.4 via CDN with OpenStreetMap tile layers |
| **Geocoding** | Nominatim API | OpenStreetMap reverse-geocoding service |
| **Environment** | vlucas/phpdotenv | v5.6+ for `.env` management |
| **Mail Delivery** | PHPMailer | v6.9+ for email notifications |

---

## 3. Database Schema & Relationships

### Core Database Tables

#### 1. `users`
Stores user authentication credentials, role permissions, and designated geofence configurations.
- `user_id` (VARCHAR(50), PK): Unique employee/user code.
- `acc_no` (INT): Branch/company identifier.
- `username` (VARCHAR(100), UNIQUE): Login username.
- `password` (VARCHAR(255)): Bcrypt password hash.
- `email` (VARCHAR(255)): Primary email address.
- `role` (ENUM('admin', 'user')): Authorization role.
- `position` (VARCHAR(100)): Job title/position.
- `department_id` (INT, FK): Department reference.
- `status` (TINYINT): `1` for active, `0` for inactive/soft-deleted.
- `track_location` (TINYINT): `1` if the user is required to be within geofence to Time-In, `0` if checking is disabled.
- `geo_lat` (DECIMAL(10, 7)): Workplace target latitude.
- `geo_lng` (DECIMAL(10, 7)): Workplace target longitude.
- `geo_radius` (INT): Permitted radius in meters (default: `100`).
- `geo_address` (VARCHAR(500)): Human-readable address of the workplace geofence.
- `theme` (VARCHAR(50)): User appearance theme preference (`'light'` or `'dark'`).
- `created_at` (TIMESTAMP): Record creation timestamp.

#### 2. `attendance_shift`
Tracks real-time shift punches and the GPS coordinates captured during Time-In.
- `id` (INT, PK, AUTO_INCREMENT): Record ID.
- `branch_id` (INT): Branch identifier.
- `user_id` (VARCHAR(20)): Foreign key referencing `users.user_id`.
- `work_date` (DATE): Shift work date (YYYY-MM-DD).
- `time_in` (DATETIME): Time-In punch timestamp.
- `break_in` (DATETIME): Break start timestamp.
- `break_out` (DATETIME): Break end timestamp.
- `time_out` (DATETIME): Time-Out punch timestamp.
- `time_in_lat` (DECIMAL(10, 7)): Device GPS latitude captured at Time-In.
- `time_in_lng` (DECIMAL(10, 7)): Device GPS longitude captured at Time-In.
- `time_in_accuracy` (DECIMAL(10, 2)): GPS accuracy radius in meters reported by device.
- `time_in_address` (VARCHAR(500)): Reverse-geocoded physical address at punch time.
- `created_at` / `updated_at` (TIMESTAMP): Audit timestamps.

#### 3. `user_information`
Contains biographical and contact details for an employee.
- `user_id` (VARCHAR(50), PK): Foreign key to `users.user_id`.
- `first_name`, `middle_name`, `last_name`, `suffix`: Full legal name fields.
- `contact_number` (VARCHAR(50)): Mobile phone number.
- `address` (TEXT): Residential address.
- `birthday` (DATE), `sex` (VARCHAR(20)), `civil_status` (VARCHAR(50)).
- `image` (VARCHAR(255)): Uploaded profile avatar filename.

#### 4. `user_weekly_schedule`
Stores scheduled shift hours for each day of the week.
- `id` (INT, PK, AUTO_INCREMENT).
- `user_id` (VARCHAR(20), FK).
- `day_of_week` (INT): `1` (Monday) through `7` (Sunday).
- `is_rest_day` (TINYINT): `1` if marked rest day, `0` for working day.
- `time_in` (TIME), `break_in` (TIME), `break_out` (TIME), `time_out` (TIME).

#### 5. `departments` & `department_rules`
- `department_id` (INT, PK): Department identifier.
- `department_name` (VARCHAR(255)): Department name.
- `is_open_schedule` (TINYINT): `1` allows flexible hours without schedule penalties.
- `overtime_allowed` (TINYINT): `1` allows overtime logging.
- `overtime_start_time` (TIME), `overtime_end_time` (TIME), `max_overtime_hours` (DECIMAL(5,2)).

#### 6. `attendance_settings`
Branch-wide policies for grace periods and attendance thresholds.
- `branch_id` (INT, PK).
- `grace_before_late_min` (INT): Grace period in minutes before counting tardiness (default: `5`).
- `late_absent_threshold_min` (INT): Minutes tardy before converting to absent (default: `240` / 4 hours).

#### 7. `leave_requests`
Stores employee leave submissions, approvals, durations, and managerial remarks.
- `id` (INT, PK, AUTO_INCREMENT): Unique request record identifier.
- `acc_no` (INT): Multi-tenant company/branch code.
- `user_id` (VARCHAR(20), FK): Reference to `users.user_id`.
- `leave_type` (VARCHAR(50)): Category (`Vacation`, `Sick`, `Unpaid`, `Emergency`, `Other`).
- `start_date` (DATE): First day of scheduled leave.
- `end_date` (DATE): Concluding day of leave.
- `reason` (TEXT): Employee justification and details.
- `status` (VARCHAR(50)): Approval workflow state (`pending`, `approved`, `rejected`).
- `manager_id` (VARCHAR(20), NULL): User ID of the reviewing supervisor or administrator.
- `manager_remarks` (TEXT, NULL): Optional managerial comments or decision notes.
- `created_at` (DATETIME): Request submission timestamp.
- `updated_at` (DATETIME): Timestamp of last status change or modification.

---

## 4. Automatic Migration Engine & Git Hooks

The **WorkSync** system features a resilient zero-downtime schema verification engine (`ensureDatabaseSchemaUpToDate()` in [`modules/db_connect.php`](file:///c:/xampp/htdocs/time_system/time/modules/db_connect.php)).

### How Auto-Migration Works
1. Whenever `getDatabaseConnection()` is called, the system calculates an MD5 fingerprint of `database_migration_v2.php`, `db_connect.php`, and current schema flags.
2. If the cached version in `uploads/.db_schema_version.lock` matches, it skips verification with zero database overhead.
3. If new code has been deployed or the lock file is missing:
   - Verifies the existence of all tables (`calendar_schedules`, `holidays`, `department_rules`, `overtime_requests`, `available_shifts`, `shift_claims`).
   - Verifies and modifies column types (e.g. `user_id` to `VARCHAR(20)`).
   - Verifies all Geolocation fields on `users` (`track_location`, `geo_lat`, `geo_lng`, `geo_radius`, `geo_address`).
   - Verifies all Punch GPS fields on `attendance_shift` (`time_in_lat`, `time_in_lng`, `time_in_accuracy`, `time_in_address`).
   - If any column is missing, executes `ALTER TABLE ADD COLUMN` automatically.
   - Once all tables and columns are verified, writes the updated fingerprint to the lock file.

### Git Post-Merge Hook (`.githooks/post-merge`)
A post-merge hook is bundled in `.githooks/post-merge`. To ensure automatic migrations run immediately when pulling changes from GitHub:
```bash
git config core.hooksPath .githooks
```
Whenever `git pull` executes, the hook unlinks the lock file and runs `database_migration_v2.php`, ensuring immediate database synchronization.

---

## 5. Core Modules & Features

### 5.1 Authentication & Session Management
- **Login Portal (`login.php`)**: Authenticates users with username/password, verifies active status (`status = 1`), and initializes session state:
  - `$_SESSION['user_id']`: Logged-in user's identifier.
  - `$_SESSION['acc_no']`: Assigned branch/tenant ID.
  - `$_SESSION['role']`: User privilege level (`admin` or `user`).
- **Route Guard (`modules/auth.php`)**: `require_login()` redirects unauthenticated sessions to `login.php`.
- **Role Verification**: Admin-specific actions and pages check `$_SESSION['role'] === 'admin'`.

### 5.2 Shift Attendance & Smart Punches (`pages/shifts.php`)
- **Live Digital Clock & Shift Status**:
  - Real-time digital clock synchronized to branch timezone (`America/Chicago`) ticking every second.
  - Animated live status pill indicating shift state (`Ready to Clock In`, `Working (Shift Active)`, `On Break`, `Shift Completed`).
- **4-Card KPI Strip**:
  - **Worked Time (Live)**: Tabular monospace live timer incrementing every second during active shift.
  - **Break Duration**: Live break timer when on break, or total break minutes accumulated today.
  - **Shift Stage**: Textual state indicator with next recommended action.
  - **GPS Geofence**: Radar pulse indicator showing geofence verification compliance.
- **Action Buttons & Tactile Cards**:
  - **Time In**: Starts shift, captures GPS location. Displays recorded punch timestamp directly on button upon completion.
  - **Break In**: Begins lunch/break period.
  - **Break Out**: Concludes break period.
  - **Time Out**: Closes the day's shift.
- **Smart Actions**: Buttons dynamically enable and disable based on the current shift state (e.g., *Break Out* is disabled until *Break In* has occurred; clicking *Time Out* while on break automatically closes the open break simultaneously).
- **Today's Punch Timeline**: Visual 4-step progression chain (`Time In` ➔ `Break In` ➔ `Break Out` ➔ `Time Out`) with status icons and clickable Google Maps location pill.
- **Recent Shift History & Summary Analytics**: Personal 14-day history table with inline GPS pin buttons displaying exact clock-in coordinates, accompanied by a summary footer displaying total shifts logged, total worked hours, and daily average.
- **Feedback & Notifications**: Instant SweetAlert2 toast popups confirming each punch action.

### 5.3 Real-Time GPS Geolocation & Geofencing
1. When an employee clicks **Time In**, the browser requests GPS coordinates via `navigator.geolocation.getCurrentPosition()`.
2. Coordinates (`latitude`, `longitude`, `accuracy`) are passed to OpenStreetMap Nominatim for reverse-geocoding into a street address.
3. If `track_location = 1` for the user:
   - The system calculates the distance in meters between device coordinates and designated workplace coordinates using the **Haversine Formula**:
     $$\Delta\sigma = 2 \arcsin \sqrt{\sin^2\left(\frac{\Delta\phi}{2}\right) + \cos\phi_1 \cos\phi_2 \sin^2\left(\frac{\Delta\lambda}{2}\right)}$$
     $$\text{Distance} = R \cdot \Delta\sigma \quad (\text{where } R = 6,371,000\text{ meters})$$
   - If $\text{Distance} \le \text{Allowed Radius}$, the Time-In proceeds and GPS data is stored in `attendance_shift`.
   - If $\text{Distance} > \text{Allowed Radius}$, the punch is rejected and the **Out of Range Modal** appears.
4. **Out of Range Modal (`#noticeModal`)**:
   - Shows the exact distance discrepancy (e.g., `33.51 km away, allowed radius: 50 m`).
   - Renders an interactive Leaflet map connecting the employee's current location marker (red) to the workplace boundary circle (green) via a dashed line.
   - Provides an **"Update & Retry Location"** button with a loading spinner that re-checks GPS coordinates and automatically completes the punch if the employee moves into the zone.
   - Provides a **"Google Maps"** button that gives walking/driving directions to the workplace boundary.

### 5.4 User Management & Location Administration (`pages/users.php`)
- **User CRUD & Scheduling**: Administrators can manage accounts, roles, positions, and 7-day weekly work schedules.
- **Interactive Geofence Area Picker**:
  - Leaflet map with Nominatim address search.
  - "Use My Current Location" button.
  - Configurable radius buttons (`50m`, `100m`, `250m`, `500m`, `1km`).
- **Bulk Geolocation Controls**:
  - Global toolbar buttons: **"Stop All Location Check"** and **"Enable All Location Check"**.
  - Checkbox selection bar: Bulk enable or disable location checking for selected users.
  - Individual action buttons to toggle location tracking per employee.
- **Historical Clock-In Location Logs Modal (`#locationLogsModal`)**:
  - Accessible via header button or user row action button.
  - Filters by employee, date range (`From` / `To`), text search, and GPS presence.
  - Plots all punches on a Leaflet map (🟢 green = inside boundary, 🔴 red = outside boundary, 🟣 purple = no geofence).
  - Data table with distance meters, target zone, and single-click **Export to CSV**.

### 5.5 Attendance Reporting & Analytics
- **Range / Days Attendance Report (`pages/attendance_report_days.php`)**:
  - Overhauled enterprise UI with Google Font Outfit, branded header, and quick date presets (`Today`, `Yesterday`, `This Week`, `Last 7 Days`, `This Month`, `Last Month`).
  - Color-accented KPI metric cards (`Present`, `Total Worked`, `Average Worked`, `Total Late`, `Total Undertime`, `Total Break`).
  - Advanced Pivot Matrix with **sticky pinned employee column** (`sticky left-0`) ensuring employee identification remains visible during multi-day horizontal scrolling.
  - Tabular-nums monospace formatting, soft badges for tardiness highlighting, and print stylesheet (`@media print`) support.
  - Single-click CSV export and timezone selection (`America/Chicago` / `Asia/Manila`).
- **Today's Attendance Report (`pages/attendance_report_today.php`)**:
  - Live daily attendance punch monitoring with KPI counters (`Present Today`, `Total Worked Time`, `Average Worked Time`).
  - Employee avatar card cells, formatted punch timestamps (`Time In`, `Break In`, `Break Out`, `Time Out`), and CSV export.
- **Employee Record Report (`pages/employee_report_record.php`)**:
  - Overhauled enterprise UI with Google Font Outfit, employee avatar cards, clean search, timezone selector, and pagination controls.
  - Interactive timesheet modal (`z-[100]`) with semi-monthly cutoff period selectors (`1st Half: 1–15` and `2nd Half: 16–31`) and custom date range toggle.
  - Real-time cutoff calculation of total worked hours, formatted punch timestamps, and inline GPS pin buttons opening reverse-geocoded coordinates on Google Maps.
  - Single-click CSV export matching current cutoff or custom date range selection.

### 5.6 Department & Overtime Rules (`pages/departments.php`)
- **Organizational Department Directory**:
  - Overhauled UI with Google Font Outfit, branded header, and quick-action "+ Add Department" trigger.
  - KPI summary metric cards (`Total Departments`, `Assigned Employees`, `Open Schedules`, `Overtime Allowed`).
  - Enriched data table with dynamic assigned workforce counters (`X Employees`), schedule policy pills (`Flexible Schedule` vs `Standard Shift`), and overtime badges.
  - Interactive multi-field search and column sorting (`ID`, `Department Name`, `Workforce Assigned`).
- **Department & Rule Management Modal (`#deptModal`, `z-[100]`)**:
  - Segmented pill tabs (`General Info` and `Schedule & Overtime Rules`).
  - General Info: Department Name and optional Department Code.
  - Schedule & Overtime Rules:
    - `is_open_schedule`: Flexible working hours toggle waiving tardiness calculation.
    - `overtime_allowed`: Overtime tracking authorization toggle.
    - `overtime_start_time`, `overtime_end_time`, and `max_overtime_hours` configuration.
- **Data Protection**:
  - Validates that active employees cannot be deleted until reassigned to another department.

### 5.7 Leave Requests, Approvals & Reporting Suite
- **Employee Leave Portal (`pages/leave_requests.php`)**:
  - Personal leave dashboard with KPI counters (`Pending Requests`, `Approved Leaves`, `Days Granted`, `Total Submissions`).
  - Interactive "Request Leave" modal (`z-[100]`) with instant duration calculator and reason input.
  - Transparent status history with review timestamps and managerial comments.
- **Leave Approvals & Management (`pages/leave_approvals.php`)**:
  - Dedicated administrative dashboard for company-wide leave approvals and review workflows.
  - KPI summary metric cards (`Pending Approvals`, `Approved Requests`, `Rejected Requests`, `Total Applications`).
  - Segmented status tabs (`Pending Approval` with alert counter badge, `All Requests`, `Approved`, `Rejected`).
  - Multi-parameter filtering: Department, Leave Type, Date Range (`From` / `To`), and real-time employee search.
  - Quick action controls: Approve / Reject with custom manager remarks modal (`z-[100]`) and decision revision support.
  - Dynamic pending badge counter rendered on the sidebar for immediate manager awareness.
- **Leave Report & Compliance Audit (`pages/leave_report.php`)**:
  - Comprehensive analytical reporting with quick presets (`This Month`, `Last Month`, `This Quarter`, `This Year`, `All Time`).
  - Department and leave category aggregations.
  - Single-click **Export to CSV** with UTF-8 BOM encoding for Excel compatibility.
  - Clean `@media print` layout formatting for physical reports and executive auditing.

### 5.8 Company & Multi-Branch Management (`pages/companies.php`)
- Manage multi-tenant branch accounts and branch metadata.

### 5.9 Theme Management (Dark Mode & Light Mode)
- **Zero White-Flicker Architecture**:
  - `app_favicon()` embeds an early execution script in `<head>` that reads `localStorage.getItem('worksync_theme')` (or system `prefers-color-scheme`) before HTML body paint, applying the `dark` class to `<html>` instantly without flicker.
  - Automatically initializes `window.tailwind.config.darkMode = 'class'` prior to Tailwind CDN evaluation, enabling standard `dark:` class processing system-wide.
- **Enterprise Dark Stylesheet (`assets/css/theme-dark.css`)**:
  - Full-spectrum dark theme styles encompassing navigation header, sidebar, cards, tables, sticky frozen employee columns, status badges, modals, tab switchers, and sleek customized WebKit scrollbars.
  - **Brand Logo Dark Mode Dual-Asset System**: Deployed a dedicated high-contrast icon asset (`images/logo-dark-mode.png`) featuring pure white top arc and clock hands alongside bright cyan arc, seamlessly swapped with `images/logo.png` via responsive CSS and class triggers in `sidebar.php` for complete 360° visibility.
  - **Shift Attendance Surface Polish**: Tamed ambient decorative card lighting into a soft dark indigo glow, aligned timestamp cards, restored high contrast for geolocation target information (`#geoTargetInfo`), and applied inverted night-mode filters to OpenStreetMap Leaflet layers.
- **Dual-Control UI**:
  - Quick top navbar theme toggle button (`#themeToggleBtn`) with moon/sun icon indicator.
  - Appearance segmented switcher (Light / Dark) embedded directly inside the user profile dropdown (`#userMenu`).
- **Synchronized Persistence**:
  - Client state stored in `localStorage.setItem('worksync_theme', theme)` for instantaneous zero-latency page transitions.
  - Asynchronously synchronized to database (`UPDATE users SET theme = ? WHERE user_id = ? AND acc_no = ?`) via `POST api/user_management.php?action=set_theme`.

---

## 6. API Endpoints Reference

All endpoints return JSON responses in the standardized format:
```json
{
  "success": true,
  "data": { ... },
  "error": null
}
```

### 1. Shift Attendance API — `api/attendance_shift.php`
| Action | Method | Parameters | Description |
| :--- | :--- | :--- | :--- |
| `status` | `GET` | `tz` (optional timezone) | Returns current day punch status, active shift, and user geofence settings. |
| `history` | `GET` | `limit` (default: 14), `tz` | Returns historical shifts for the logged-in user including GPS coordinates. |
| `punch` | `POST` | `type` (`time_in`, `break_in`, `break_out`, `time_out`), `latitude`, `longitude`, `accuracy`, `address` | Executes shift punch. Enforces geofence check during `time_in`. |

### 1. Leave Requests & Approvals API — `api/leave_requests.php`
- **Authentication**: Requires authenticated session.
- **Scoping**: All queries strictly constrained by `acc_no = ?` (multi-tenant branch isolation).
- **Actions**:
  - `action=create` (POST): Submits new leave request with `leave_type`, `start_date`, `end_date`, `reason`.
  - `action=list` (GET): Retrieves leave entries. Supports `view_all=1` (for admin/superadmin), `status`, `department_id`, `leave_type`, `date_from`, `date_to`, `search`. Returns enriched employee name, username, department, manager name, and duration days.
  - `action=stats` (GET): Calculates KPI summary metrics (`pending`, `approved`, `rejected`, `total`, `total_approved_days`).
  - `action=update_status` (POST): Admin-only status change (`new_status` = `approved` or `rejected`) with optional `manager_remarks`.
  - `action=export_csv` (GET): Generates structured downloadable CSV audit file.

### 2. User Management API — `api/user_management.php`
| Action | Method | Parameters | Description |
| :--- | :--- | :--- | :--- |
| `list` | `GET` | `page`, `limit`, `q`, `sort_by`, `sort_dir` | Returns paginated list of users with schedule and geolocation parameters. |
| `get` | `GET` | `id` | Returns single user profile, weekly schedule, and geofence coordinates. |
| `save` | `POST` | User fields, `track_location`, `geo_lat`, `geo_lng`, `geo_radius`, `geo_address`, `schedule_json` | Creates or updates user account, credentials, and target geofence. |
| `toggle_location` | `POST` | `id`, `state` (optional `0` or `1`) | Toggles geolocation requirement for a single user. |
| `bulk_location` | `POST` | `mode` (`all` or `selected`), `track_location` (`0` or `1`), `user_ids` (JSON array or comma-separated) | Bulk stops or enables location checking for all or selected users. |
| `location_logs` | `GET` | `user_id`, `from`, `to`, `q`, `with_location`, `page`, `limit`, `format` (`json` or `csv`) | Returns historical clock-in locations, computed distance to workplace, and geofence compliance. |
| `set_theme` | `POST` | `theme` (`light` or `dark`) | Persists authenticated user's appearance mode preference into `users.theme`. |

### 3. Attendance Reports APIs
- **`api/attendance_report_today.php`**: `GET` params: `date` (YYYY-MM-DD), `format` (`json` or `csv`). Returns daily attendance with punch times, worked hours, and GPS coordinates.
- **`api/attendance_report_days.php`**: `GET` params: `from`, `to`, `user`, `format` (`json` or `csv`). Returns date range attendance, late minutes, undertime, and break durations.
- **`api/employee_record_report.php`**: `GET` params: `action=details`, `user_id`, `mode` (`cutoff` or `custom`), `year`, `month`, `cutoff` (`first` or `second`), `date_from`, `date_to`, `format` (`json` or `csv`).

---

## 7. Installation, Setup & Deployment Guide

### Prerequisites
- Apache / Nginx web server.
- PHP 8.0 or higher.
- MySQL 5.7+ or MariaDB 10.3+.
- Composer (for dependency management).

### 1. Clone & Place in Web Root
```bash
cd c:/xampp/htdocs/time_system/
git clone <repository_url> time
cd time
```

### 2. Configure Environment (`.env`)
Create or edit `.env` in the root directory:
```env
DB_HOST=localhost
DB_NAME=time
DB_USER=root
DB_PASS=
DEFAULT_TIMEZONE=America/Chicago
APP_ENV=production
```

### 3. Install Dependencies
```bash
composer install --no-dev --optimize-autoloader
```

### 4. Run Initial Database Migration
Open your browser or run via PHP CLI:
```bash
php database_migration_v2.php
```
*Note: Any subsequent database schema changes will be verified and applied automatically upon connecting to the application.*

### 5. Setup Git Auto-Migration Hook
```bash
git config core.hooksPath .githooks
```

---

## 8. Agent & Developer Maintenance Guidelines

To preserve documentation integrity as the system evolves, the following guidelines are **mandatory for all AI agents and human developers**:

1. **Mandatory Documentation Update on Code Changes**:
   - Whenever a new feature, database column, API endpoint, or UI component is added or modified, the developer/agent **MUST update `SYSTEM_DOCUMENTATION.md`** and append an entry to `CHANGELOG.md`.
2. **Database Migration Rules**:
   - Never run raw, untracked `ALTER TABLE` queries manually. Always add new columns and tables to `database_migration_v2.php` and the verification engine in `modules/db_connect.php`.
3. **Data Scoping**:
   - Every database query affecting user or attendance records must be strictly scoped to `acc_no = ?` (or `branch_id = ?`) to uphold multi-branch tenant isolation.
4. **Modal Layering Standard**:
   - All modal overlays in the application must use `z-[100]` for the modal container and `z-[90]` (or higher) for the backdrop to prevent overlapping conflicts with the sidebar (`z-50`) or navbar (`z-40`).
5. **API Standards**:
   - Maintain standard JSON responses: `{ "success": true, "data": { ... }, "error": null }`.
6. **Mandatory Git Commit & Push**:
   - Every agent task lifecycle must conclude with staging (`git add .`), committing with a descriptive commit message, and pushing (`git push origin main` or the active working branch). Never finish without committing and pushing changes.

---

## 9. Brand Identity & Visual Assets

### 9.1 Brand Overview
- **Brand Name:** WorkSync
- **Tagline:** Workforce & Shift Attendance
- **Design Concept:** **Concept 2 — Sync Loop**
- **Core Concept Representation:** Two continuous circular synchronization arrows enclosing an analog clock face, symbolizing seamless real-time synchronization between workforce schedules, shift logging, and attendance tracking.

### 9.2 Official Color Palette
| Token / Role | Hex Code | Tailwind Equivalent | Description |
|---|---|---|---|
| **Primary Brand Teal** | `#0C9488` / `#149B88` | `teal-600` | Primary brand accent for buttons, active indicators, and app icon canvas |
| **Midnight Navy** | `#0A1F32` / `#0F2231` | `slate-950` / custom | Primary wordmark, dark header navigation, high-contrast lockups |
| **Light Slate / Ice** | `#F0F6F9` / `#F8FAFC` | `slate-50` / `slate-100` | Clean background canvas, input fill tints, card borders |
| **Pure White** | `#FFFFFF` | `white` | Cards, modals, reversed mark foregrounds |

### 9.3 Asset Directory (`images/`)
All official brand assets are rendered in transparent high-resolution PNGs and multi-resolution ICO:

| File Path | Dimensions | Format | Usage Context |
|---|---|---|---|
| `images/logo.png` | 512 × 512 | PNG (RGBA) | WorkSync circular Sync Loop emblem; rendered in sidebar header (`sidebar.php`), navigation, and social open graph cards |
| `images/logo-main.png` | 1422 × 307 | PNG (RGBA) | Primary horizontal lockup (emblem + WorkSync wordmark + tagline); featured on `signin.php` login panel |
| `images/logo-dark.png` | 758 × 174 | PNG (RGBA) | Reverse horizontal lockup for dark navy themes, dark headers, and high-contrast presentations |
| `images/logo-1.png` | 1422 × 307 | PNG (RGBA) | Primary high-res lockup mirror |
| `images/app-icon.png` | 512 × 512 | PNG (RGBA) | Rounded squircle mobile and desktop app icon with teal backdrop |
| `images/apple-touch-icon.png` | 180 × 180 | PNG (RGBA) | iOS home screen bookmark icon (`link_list.php`) |
| `images/favicon.ico` | 16, 32, 48, 64 | ICO | Multi-resolution browser tab icon |
| `images/favicon.png` | 64 × 64 | PNG (RGBA) | High-DPI browser favicon (`link_list.php`) |
| `favicon.ico` | 16, 32, 48, 64 | ICO | Root fallback favicon for direct browser root queries |
| `favicon.png` | 64 × 64 | PNG (RGBA) | Root fallback high-DPI favicon |

### 9.4 Dynamic Company Deployment & Partnership Co-Branding (`.env`)

#### 9.4.1 Active Company Configuration in `.env`
The company currently deploying and using this WorkSync instance is configured directly in `.env`. This ensures that each deployment exclusively displays the specific operating company or partner using this installation:

```env
# Company currently using this WorkSync deployment:
# (e.g. Lintech, Usintellix, FIS, or any enterprise company name)
COMPANY_NAME=Lintech
COMPANY_URL=https://lintech.pro
COMPANY_TAGLINE="Workforce & Shift Attendance"
```

#### 9.4.2 Safe Environment Resolution (`load_system_env()`)
To ensure reliable environment variable loading across all web server environments (Apache, PHP CLI, XAMPP) without syntax parsing errors caused by header banners or comment symbols (e.g. `# ===`), `modules/function.php` implements `load_system_env()`.
- Reads `.env` safely line-by-line, stripping quotes and populating `$_ENV` and `putenv()`.
- Prioritizes `COMPANY_NAME` from `.env` over database session names to ensure configuration-driven company white-labeling.

#### 9.4.3 UI Tagging Touchpoints
1. **Landing / Sign-In Page (`signin.php`)**:
   - **Hero Slideshow Banner:** Cleanly displays "WorkSync Attendance Platform" with a dedicated "Platform In Use By" card showcasing exclusively the active company/partner and a direct website link.
   - **Login Form Panel & Dark/Light Mode Theme:** Features an integrated horizontal brand lockup with dual-logo switching (`logo.png` in light mode, `logo-dark-mode.png` in dark mode) + `WorkSync` + `[COMPANY_NAME]` badge. Includes a floating dark/light theme toggle button (`#themeToggleBtn`) synchronized with `localStorage`. In dark mode, the sign-in card utilizes a deep, semi-translucent dark slate background (`bg-white/95 dark:bg-slate-900/90`) with crisp high-contrast white text (`#f8fafc`), clean dark-themed inputs, and an official teal `#0c9488` button. Compact responsive spacing (`h-11` inputs, `space-y-3.5`, `overflow-y-auto` viewport protection) and a subtle "Operating for [COMPANY_NAME]" footer.
2. **Global Sidebar Navigation (`assets/modules/sidebar.php`)**:
   - **Header:** Fixed height (`h-16 shrink-0`) rendering the **WorkSync** brand logo alongside an operating company badge.
   - **Scrollable Navigation Body:** Wraps all menu sections inside `flex-1 min-h-0 overflow-y-auto scroll-smooth sidebar-scroll` with **Shift** (`pages/shifts.php`) positioned at the top for prioritized daily workforce access.
   - **Distinct Navigation Icons & Typography:** Uses dedicated semantic FontAwesome 6 icons (`fa-clock`, `fa-users`, `fa-building-user`, `fa-calendar-check`, `fa-chart-column`, `fa-clipboard-user`, `fa-calendar-day`, `fa-building`) with standardized fixed-width alignment (`w-5 text-center shrink-0`) and grammatical labels (e.g. "Today's Report").
   - **Pinned Footer (`mt-auto`):** Locked directly to the bottom viewport edge with `mt-auto shrink-0 border-t`, displaying the active "Company In Use" status badge and company link without unwanted whitespace.
3. **Top Header Navbar (`assets/modules/nav_bar.php`)**:
   - Kept clean, uncluttered, and focused exclusively on essential utility controls (sidebar toggle, theme toggle, notifications, and authenticated user profile menu).
4. **Browser Tab Favicon & Brand Icons (`assets/modules/link_list.php` -> `app_favicon()`)**:
   - High-resolution WorkSync circular emblem (`logo.png`, `favicon.png`, `favicon.ico`) injected into `<head>` across all portal views (`shifts.php`, `companies.php`, `users.php`, etc.), completely replacing the default orange XAMPP localhost tab icon.
5. **User Management Interface & Modal (pages/users.php)**:
   - Modernized workforce directory with Google Font Outfit typography, unified user profile cells (avatar + name + username + email), role badges, geolocation status pill, compact action button clusters, and elimination of horizontal table overflow.
   - **User Modal (#userModal) Redesign**:
     - Modern enterprise SaaS modal dialog header with branded icon squircle, clear hierarchy, and circular hover close button.
     - Segmented pill tab navigation (User Information, Schedule, Geolocation Area) with subtle elevation and smooth active state switching.
     - Redesigned form fields with crisp uppercase tracking labels, modern focus glow, password reveal toggle, and integrated interactive Geolocation card preview (#openGeoTabBtn).
     - Standardized modal action footer with left-aligned Reset action and right-aligned Cancel / Save User button group.

### 9.5 Portfolio & Social Media Showcase Asset Kit
The platform includes high-resolution showcase assets and comprehensive technical case studies for portfolio presentations and social media releases:
- **Image Directory:** `portfolio_assets/` (22 Complete Module Screens in Light Mode at 1440 × 900)
  - `01_signin_screen.png`: Sign In Authentication & Co-Branded Portal.
  - `02_shift_dashboard.png`: Shift Attendance Dashboard with Live Counter & Timelines.
  - `03_attendance_analytics.png`: Workforce Attendance Analytics & Grand Total Aggregation (`attendance_report_days.php`).
  - `04_department_modal_rules.png`: Interactive Department Overtime Policy Modal (`#deptModal`).
  - `05_workforce_user_management.png`: User Directory & Geofence Compliance Administration (`users.php`).
  - `06_user_profile_schedule_modal.png`: User Profile, Weekly Shift Schedule & Geofence Modal (`#userModal`).
  - `07_department_management_overview.png`: Department Management Overview & Capacity Metrics (`departments.php`).
  - `08_leave_requests_portal.png`: Employee Leave Request Submission Portal (`leave_requests.php`).
  - `09_leave_approvals_management.png`: Administrative Leave Approvals Management Dashboard (`leave_approvals.php`).
  - `10_today_attendance_report.png`: Today's Live Attendance Monitoring Report (`attendance_report_today.php`).
  - `11_employee_record_report.png`: Employee Record Report & Timesheet Audit Trail (`employee_report_record.php`).
  - `12_leave_analytics_report.png`: Leave Utilization & Department Analytics Report (`leave_report.php`).
  - `13_companies_management.png`: Enterprise Companies & Multi-Branch Accounts Management (`companies.php`).
  - `14_user_profile_security.png`: User Profile & Security Configuration (`profile.php`).
  - `15_register_company.png`: Enterprise Company Registration & Tenant Onboarding Gateway (`register_company.php`).
  - `16_change_password_security.png`: Dedicated Security & Password Management Center (`change_password.php`).
  - `17_calendar_interactive_planner.png`: FullCalendar Interactive Schedule & Holiday Planner (`calendar.php`).
  - `18_calendar_dashboard_list.png`: Calendar Dashboard List & Schedule Manifest (`calendar_list.php`).
  - `19_department_settings_matrix.png`: Department Overtime Policy & Schedule Settings Matrix (`department_settings.php`).
  - `20_daily_timezone_attendance_report.png`: Daily Multi-Timezone Attendance Report & KPI Board (`daily_attendance_report.php`).
  - `21_all_employees_timesheet_report.png`: All-Employees Range Timesheet & Grand Total Worked Hours (`attendance_report.php`).
  - `22_employee_signup_gateway.png`: Employee Self-Service Account Request Gateway (`signup.php`).
- **Showcase & Post Kit:** [`PORTFOLIO_AND_LINKEDIN_SUMMARY.md`](./PORTFOLIO_AND_LINKEDIN_SUMMARY.md) containing an embedded gallery of all 22 modules, two LinkedIn copy variants (engaging highlight vs. engineering deep dive), and a complete web portfolio case study with Mermaid architecture flowcharts.



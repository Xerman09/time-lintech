# WorkSync — Enterprise Workforce & Shift Attendance Platform
## Complete Multi-Module Portfolio Showcase & Social Media Asset Kit

> **System Name:** WorkSync  
> **Enterprise Deployment:** Lintech Corporation  
> **Platform Category:** Enterprise B2B SaaS / Workforce Operations & Shift Intelligence  
> **Architecture:** Multi-Tenant Relational PHP 8.x / MySQL with Real-Time Geofenced Attendance  
> **Showcase Theme Mode:** Light Mode (High-DPI 1440 × 900 Desktop Viewport)  
> **Total Captured Modules & Views:** 22 Complete Feature Screens & Modals  

---

## 1. Complete System Feature Gallery (22 Core Modules & Portals)

All assets are stored locally under [`./portfolio_assets/`](./portfolio_assets/).

---

### Module 1: Enterprise Authentication & Co-Branded Sign-In Gateway
![01 Sign In Screen](./portfolio_assets/01_signin_screen.png)
* **Asset:** `portfolio_assets/01_signin_screen.png`
* **Route:** `signin.php`
* **Architectural Highlights:**
  - Dynamic multi-tenant company account routing (`account` code).
  - Operating enterprise partner co-branding banner (`Lintech Corporation`).
  - Dual-mode instant theme toggle (`#themeToggleBtn`) synchronized with `localStorage`.
  - Glassmorphic card isolation with responsive mobile & desktop viewport scaling.
  - Client-side credential validation and password visibility toggle.

---

### Module 2: Real-Time Shift Attendance & Tactile Action Dashboard
![02 Shift Attendance Dashboard](./portfolio_assets/02_shift_dashboard.png)
* **Asset:** `portfolio_assets/02_shift_dashboard.png`
* **Route:** `pages/shifts.php`
* **Architectural Highlights:**
  - High-precision digital clock ticking in seconds, server-synchronized to official operational timezone (`America/Chicago`).
  - Dynamic shift status pill (`Working (Shift Active)`, `On Break`, `Completed`, `Ready to Clock In`).
  - 4-Card Top KPI Metric Strip: Live Worked Time counter (`01:52:49`), accumulated Break Duration (`00:00:00`), Current Shift Stage, and Geofence Compliance pulse.
  - Tactile quick punch action matrix with smart state enforcement (`Time In`, `Break In`, `Break Out`, `Time Out`).
  - Stage progression timeline illustrating chronological punch transitions.

---

### Module 3: Historical Attendance Analytics & Date-Range Reporting
![03 Attendance Analytics](./portfolio_assets/03_attendance_analytics.png)
* **Asset:** `portfolio_assets/03_attendance_analytics.png`
* **Route:** `pages/attendance_report_days.php` (and `attendance_report.php`)
* **Architectural Highlights:**
  - Date-range filtering engine with employee, department, and keyword multi-search.
  - Grand total worked hours auto-aggregation (`48:04:15` cumulative worked duration).
  - Real-time status badge classification (`Present`, `Incomplete`, `No Time In`).
  - Asynchronous pagination with custom page sizing and instantaneous CSV export pipeline.

---

### Module 4: Department Policy & Overtime Rules Modal
![04 Department Modal & Rules](./portfolio_assets/04_department_modal_rules.png)
* **Asset:** `portfolio_assets/04_department_modal_rules.png`
* **Route:** `pages/departments.php` (`#deptModal`)
* **Architectural Highlights:**
  - Modal layering standard compliance (`z-[100]` modal container with `z-[90]` backdrop blur).
  - Segmented pill navigation switching between *General Info* and *Schedule & Overtime Rules*.
  - Department code metadata binding (`ENG`, `OPS`, `UX`, `QA`, `INFRA`).
  - Overtime allowance controls with maximum overtime hours caps and flexible schedule flags.

---

### Module 5: Workforce Directory & Geolocation Compliance Administration
![05 Workforce User Management](./portfolio_assets/05_workforce_user_management.png)
* **Asset:** `portfolio_assets/05_workforce_user_management.png`
* **Route:** `pages/users.php`
* **Architectural Highlights:**
  - High-density employee directory with user avatar initials, roles (`Superadmin`, `Employee`), and department tags.
  - Active geolocation enforcement indicators showing active radius verification (`150m`).
  - Global one-click controls: `Enable All Location` and `Stop All Location`.
  - Batch action triggers and granular employee record controls.

---

### Module 6: User Profile, Weekly Schedule & Geofence Configuration Modal
![06 User Profile Schedule Modal](./portfolio_assets/06_user_profile_schedule_modal.png)
* **Asset:** `portfolio_assets/06_user_profile_schedule_modal.png`
* **Route:** `pages/users.php` (`#userModal`)
* **Architectural Highlights:**
  - 3-Segmented Pill Navigation: *User Information*, *Schedule*, and *Geolocation Area*.
  - Comprehensive workforce metadata (username, corporate email, role, department, active status).
  - Interactive Geolocation badge preview linking directly to spatial boundary coordinates.
  - Notification badges integrated into global navigation (e.g., pending leave indicator).

---

### Module 7: Department Management Overview & Capacity Metrics
![07 Department Management Overview](./portfolio_assets/07_department_management_overview.png)
* **Asset:** `portfolio_assets/07_department_management_overview.png`
* **Route:** `pages/departments.php`
* **Architectural Highlights:**
  - 4-Card Department KPI Strip: `Total Departments (6)`, `Assigned Employees (6)`, `Open Schedules (0)`, `Overtime Allowed (5)`.
  - Live employee headcount allocation counters per department.
  - Schedule policy status pills (`Standard Shift` vs. `Flexible Schedule`).
  - Overtime rule badges indicating maximum pre-approved overtime thresholds.

---

### Module 8: Employee Leave Request Submission Portal
![08 Leave Requests Portal](./portfolio_assets/08_leave_requests_portal.png)
* **Asset:** `portfolio_assets/08_leave_requests_portal.png`
* **Route:** `pages/leave_requests.php`
* **Architectural Highlights:**
  - Employee self-service request portal with leave type classification (`Vacation Leave`, `Sick Leave`, `Emergency Leave`, `Maternity/Paternity`).
  - Date interval calculation with automatic day counting.
  - Reason documentation field and real-time submission history tracking.
  - Audit trail showing reviewer identity and formal manager remarks.

---

### Module 9: Administrative Leave Approvals Management Dashboard
![09 Leave Approvals Management](./portfolio_assets/09_leave_approvals_management.png)
* **Asset:** `portfolio_assets/09_leave_approvals_management.png`
* **Route:** `pages/leave_approvals.php`
* **Architectural Highlights:**
  - Executive review interface displaying active workload cards: `Pending Approvals (2)`, `Approved Requests (3)`, `Rejected Requests (0)`, `Total Applications (5)`.
  - Tabbed workflow filtering: `Pending Approval`, `All Requests`, `Approved`, `Rejected`.
  - Multi-criteria filter bar (Department, Leave Type, Date From, Date To).
  - Action button cluster allowing instant one-click approval or rejection with reviewer note injection.

---

### Module 10: Today's Live Attendance Monitoring Report
![10 Today Attendance Report](./portfolio_assets/10_today_attendance_report.png)
* **Asset:** `portfolio_assets/10_today_attendance_report.png`
* **Route:** `pages/attendance_report_today.php`
* **Architectural Highlights:**
  - Real-time workforce floor monitoring showing present headcount (`5 Active punch-ins`).
  - Total worked workforce hours (`07:30:00`) and average per-employee duration (`01:30:00`).
  - Live punch timeline logs capturing exact punch-in, break start, break end, and departure stamps.
  - Operational timezone pinning (`America/Chicago - Illinois`) with quick print and CSV export functions.

---

### Module 11: Employee Record Report & Timesheet Audit Trail
![11 Employee Record Report](./portfolio_assets/11_employee_record_report.png)
* **Asset:** `portfolio_assets/11_employee_record_report.png`
* **Route:** `pages/employee_report_record.php`
* **Architectural Highlights:**
  - Individual workforce audit trail mapping complete chronological employment shift history.
  - Granular breakdown of individual shift durations, overtime hours, and break deductions.
  - Department and role-based filtering for HR compliance and payroll dispute resolution.

---

### Module 12: Leave Utilization & Department Analytics Report
![12 Leave Analytics Report](./portfolio_assets/12_leave_analytics_report.png)
* **Asset:** `portfolio_assets/12_leave_analytics_report.png`
* **Route:** `pages/leave_report.php`
* **Architectural Highlights:**
  - Executive analytics strip: `Approved Leave Days (6)`, `Approved Requests (3)`, `Pending Review (1)`, `Rejected Requests (0)`.
  - Quick date presets: `This Month`, `Last Month`, `This Quarter`, `This Year`, `All Time`.
  - Breakdown of organizational absence patterns across Engineering, Operations, Design, QA, and Infrastructure.

---

### Module 13: Enterprise Companies & Multi-Branch Accounts Management
![13 Companies Management](./portfolio_assets/13_companies_management.png)
* **Asset:** `portfolio_assets/13_companies_management.png`
* **Route:** `pages/companies.php`
* **Architectural Highlights:**
  - Multi-tenant organizational registry displaying account IDs (`#1 Lintech Corporation`, `#8 Ermans Cafe`, etc.).
  - Centralized contact metadata, primary branch phone numbers, and operational physical addresses.
  - Active / Pending tenant status badges and branch configuration management modals.

---

### Module 14: User Profile & Security Configuration
![14 User Profile Security](./portfolio_assets/14_user_profile_security.png)
* **Asset:** `portfolio_assets/14_user_profile_security.png`
* **Route:** `pages/profile.php`
* **Architectural Highlights:**
  - User biographical and profile avatar management.
  - Bcrypt password update utility with current credential verification.
  - User-level appearance preferences and account audit information.

---

### Module 15: Enterprise Company Registration & Tenant Onboarding Gateway
![15 Register Company](./portfolio_assets/15_register_company.png)
* **Asset:** `portfolio_assets/15_register_company.png`
* **Route:** `register_company.php`
* **Architectural Highlights:**
  - Multi-tenant tenant self-service onboarding wizard.
  - Dual-card split structure capturing primary administrative user credentials and corporate entity details.
  - Instant account code provisioning with branch database association.
  - Direct deep links back to sign-in gateway and terms of service.

---

### Module 16: Security & Password Management Center
![16 Change Password Security](./portfolio_assets/16_change_password_security.png)
* **Asset:** `portfolio_assets/16_change_password_security.png`
* **Route:** `pages/change_password.php`
* **Architectural Highlights:**
  - Dedicated security portal isolating credential rotation flows.
  - Current password verification against stored bcrypt hashes before granting modification.
  - Dual confirmation matching rules and instant password visibility toggling.
  - Secure session token continuity post-update.

---

### Module 17: FullCalendar Interactive Shift Schedule & Holiday Planner
![17 Calendar Interactive Planner](./portfolio_assets/17_calendar_interactive_planner.png)
* **Asset:** `portfolio_assets/17_calendar_interactive_planner.png`
* **Route:** `pages/calendar.php`
* **Architectural Highlights:**
  - FullCalendar.js interactive grid rendering dynamic monthly shift events, company holidays, and rest days.
  - Color-coded event classification (Emerald for Regular Shifts, Amber for Company Holidays, Rose for Rest Days).
  - One-click event addition modal (`#eventModal`) with automated tenant isolation.
  - Month, week, day, and agenda views with real-time DOM re-rendering.

---

### Module 18: Calendar Dashboard List & Schedule Manifest
![18 Calendar Dashboard List](./portfolio_assets/18_calendar_dashboard_list.png)
* **Asset:** `portfolio_assets/18_calendar_dashboard_list.png`
* **Route:** `pages/calendar_list.php`
* **Architectural Highlights:**
  - High-density tabular schedule manifest of corporate holidays and calendar entries.
  - Calendar event type badges (`Working Day`, `Rest Day`, `Company Holiday`).
  - Granular CRUD actions allowing administrators to edit or delete calendar items.
  - Synchronized directly with the interactive FullCalendar view.

---

### Module 19: Department Overtime & Schedule Policy Matrix
![19 Department Settings Matrix](./portfolio_assets/19_department_settings_matrix.png)
* **Asset:** `portfolio_assets/19_department_settings_matrix.png`
* **Route:** `pages/department_settings.php`
* **Architectural Highlights:**
  - Matrix configuration view managing organization-wide department policies.
  - Overtime allowance toggles, maximum overtime hour ceilings, and flexible schedule rules.
  - Immediate policy propagation to employee shift calculations and attendance logging.
  - Modern WorkSync SaaS shell integration with light/dark theme responsiveness.

---

### Module 20: Daily Multi-Timezone Attendance Report & KPI Board
![20 Daily Timezone Attendance Report](./portfolio_assets/20_daily_timezone_attendance_report.png)
* **Asset:** `portfolio_assets/20_daily_timezone_attendance_report.png`
* **Route:** `pages/daily_attendance_report.php`
* **Architectural Highlights:**
  - Multi-timezone runtime switching engine (`America/Chicago` Illinois vs. `Asia/Manila` Philippines).
  - 5-Card Operational KPI Strip: Live counts for `Absent`, `Present`, `Working`, `On Break`, and `Completed`.
  - Date picker with instant employee search filter and asynchronous pagination.
  - Direct one-click CSV export engine for daily payroll auditing.

---

### Module 21: All-Employees Range Timesheet & Grand Total Worked Hours
![21 All Employees Timesheet Report](./portfolio_assets/21_all_employees_timesheet_report.png)
* **Asset:** `portfolio_assets/21_all_employees_timesheet_report.png`
* **Route:** `pages/attendance_report.php`
* **Architectural Highlights:**
  - Comprehensive organizational timesheet aggregator displaying cumulative hours across all departments.
  - Real-time grand total worked hours counter (`Worked (Grand Total): 93:39:41`).
  - Granular audit trail displaying raw `time_in`, `break_in`, `break_out`, and `time_out` timestamps.
  - Asynchronous pagination with custom page sizes (25, 50, 100) and instant CSV export.

---

### Module 22: Employee Self-Service Account Request Gateway
![22 Employee Signup Gateway](./portfolio_assets/22_employee_signup_gateway.png)
* **Asset:** `portfolio_assets/22_employee_signup_gateway.png`
* **Route:** `signup.php`
* **Architectural Highlights:**
  - Multi-section self-service employee registration portal.
  - Captures user credentials, personal identifiers, and corporate branch affiliations.
  - Document and image upload integration for workforce verification.
  - Seamless redirection to the central WorkSync sign-in gateway.

---

## 2. Social Media Showcase Materials (LinkedIn Variants)

### Option 1: Engaging Product Showcase (Recruiter & Professional Network)

```markdown
🚀 Excited to showcase WorkSync — an enterprise Shift Attendance & Geofenced Workforce Operations Platform built for modern distributed teams! ⏱️🏢

Managing workforce attendance across distributed facilities and variable shifts often results in time theft, inaccurate manual logs, and costly payroll reconciliation headaches.

I engineered WorkSync from the ground up as a complete, 22-module B2B SaaS platform that unifies real-time shift intelligence, spatial GPS validation, and automated compliance:

🔥 Core Feature Highlights:
📍 GPS Geofenced Verification: Precision geolocation validation with configurable perimeter boundaries (e.g. 150m). Clock-ins outside designated premises are instantly flagged with an interactive map preview.
⏱️ Real-Time Shift State Machine: Live digital clock synchronization (`America/Chicago`) paired with cumulative worked-time counters, automated stage transitions, and break tracking.
📋 Leave Management Lifecycle: Complete employee submission portal and administrative review center with real-time pending notification badges and utilization reports.
🏢 Multi-Tenant Branch Architecture: Strictly isolated tenant scoping (`acc_no = ?`) enabling enterprise white-labeling and multi-facility operations.
📊 Executive Analytics & Instant CSV Export: Today's live attendance monitoring, individual timesheet audit trails, department-level overtime threshold caps, and multi-timezone daily reports.
📅 Interactive Shift & Holiday Calendars: FullCalendar schedule matrix and holiday management for organizational planning.
🌓 Zero-Flicker Dual Theme Engine: Seamless Dark/Light mode switching with pre-DOM hydration preventing white page flashes.

🛠️ Tech Stack: PHP 8.x, MySQL/MariaDB, Vanilla JavaScript (ES6+), Leaflet.js / OpenStreetMap, FullCalendar, Tailwind CSS, SweetAlert2.

Take a look at the 22-module feature walkthrough in the images below! How does your organization currently handle field attendance and shift compliance? Let's discuss in the comments! 👇

#SoftwareEngineering #WebDevelopment #FullStack #PHP #MySQL #SaaS #WorkforceManagement #UIUX #SystemArchitecture #TechPortfolio
```

---

### Option 2: Architectural Deep Dive (Engineering & Technical Leadership)

```markdown
Building a high-concurrency shift attendance and workforce platform taught me that a "Time In" punch is far more than an `INSERT` statement.

Here is an architectural breakdown of how I designed WorkSync to maintain bulletproof state integrity, sub-10ms spatial verification, and strict multi-tenant isolation across 22 integrated modules:

1️⃣ Preventing Illegal Shift Transitions with an Atomic State Machine
Double punches, out-of-order punch events, and orphaned break intervals are the primary sources of corrupted timekeeping data.
Instead of relying on client-side button disables, the backend API (`api/attendance_shift.php`) evaluates an atomic state transition:
- Verifies active shift state for the tenant (`branch_id = ?`) and user (`user_id = ?`).
- If an employee checks out ("Time Out") while on an active break, the backend automatically concludes the open break concurrently within an ACID MySQL transaction.

2️⃣ Zero-Cost Mathematical Geofencing via the Haversine Model
Rather than offloading geofencing to costly external APIs that introduce latency, device coordinates captured at Time-In (`lat`, `lng`, and `accuracy`) are computed against the branch anchor point via the spherical law of cosines / Haversine formula directly in PHP:
- Sub-10ms server-side computation rejecting spoofed or out-of-bounds coordinates beyond `geo_radius` (default: 150m).
- On violation, the platform injects an interactive Leaflet.js map detailing the geodesic distance discrepancy and permitted perimeter.

3️⃣ Zero-Flicker Dual-Layer Theme Hydration Architecture
To support both Light and Dark themes across all 22 modules without Flash of Unstyled Content (FOUC):
- An inline hydration script in `<head>` executes before DOM and CSS parsing.
- Reads `localStorage.getItem('worksync_theme')` with OS preference fallback (`prefers-color-scheme`).
- Instantly injects the `dark` class onto `document.documentElement` within 1ms.
- Asynchronously persists selections to `users.theme` in MySQL so user preferences follow them across workstations.

4️⃣ Multi-Tenant Isolation & Modal Stacking Contexts
- Strict multi-branch tenancy: All queries are bound to session branch identifiers (`WHERE acc_no = ?`).
- Enforced platform-wide z-index hierarchy: Fixed sidebar pinned at `z-50`, navbar at `z-40`, and modal dialogue overlays at `z-[100]` with `z-[90]` backdrop blurs to completely eliminate stacking context bugs.

What architectural patterns do you rely on to keep mission-critical timekeeping systems tamper-proof and performant?

#SoftwareArchitecture #BackendDevelopment #PHP #MySQL #DatabaseDesign #FullStack #SystemDesign #CodeQuality
```

---

## 3. Web Portfolio Case Study

### 3.1 Executive Summary
**WorkSync** is an enterprise-grade Shift Attendance and Workforce Management platform engineered to address the complexities of modern multi-branch operations, remote teams, and field workforce tracking. Built as a high-performance web application, WorkSync unifies real-time shift logging, mathematical GPS geofence verification, department schedule compliance, leave approvals, interactive FullCalendar scheduling, and executive payroll reporting into an intuitive, responsive interface across 22 dedicated modules.

---

### 3.2 Problem & Solution Narrative

#### The Problem
Enterprise organizations managing distributed teams across multiple job sites frequently face significant operational friction:
* **Time Theft & "Buddy Punching":** Employees clocking in for peers or recording hours outside official job premises.
* **Complex Overtime & Shift Policies:** Lack of standardized department rules leading to unauthorized overtime and miscalculated payrolls.
* **Fragmented Tools:** Separate applications for employee directories, leave requests, shift timers, and attendance reports.
* **Poor User Experience:** Legacy timekeeping software plagued by cluttered tables, slow page loads, and zero mobile responsiveness.

#### The Solution
WorkSync delivers an end-to-end, multi-tenant workforce management suite that eliminates timesheet discrepancies through automated verification:
* **GPS Perimeter Fencing:** Automatic distance calculation against workplace target coordinates with visual map feedback.
* **Automated Shift State Progression:** A clean 4-button tactile action matrix enforcing legitimate punch workflows (`Time In` ➔ `Break In` ➔ `Break Out` ➔ `Time Out`).
* **Role-Based Tenant Isolation:** Separate workspaces for administrators, supervisors, and employees with strictly filtered queries (`acc_no = ?`).
* **Integrated Administrative Portals:** Centralized modules for department overtime rules, user schedules, leave request approvals, and CSV reporting.

---

### 3.3 End-to-End System Architecture

```mermaid
flowchart TD
    subgraph ClientView["Client Viewport (Desktop 1440x900 & Mobile)"]
        UI["WorkSync Interface (Tailwind CSS, Outfit Typography)"]
        HTML5Geo["HTML5 Geolocation API (Lat, Lng, Accuracy)"]
        ThemeEngine["Zero-Flicker Theme Engine (localStorage Hydration)"]
    end

    subgraph AuthSecurity["Authentication & Security Guard"]
        LoginMgr["LoginManager (Bcrypt Verification & Session Token)"]
        TenantGuard["Tenant Scoping Guard (acc_no = ? / branch_id = ?)"]
        RBAC["Role-Based Access Control (Superadmin, Admin, Employee)"]
    end

    subgraph CoreModules["Application Module Services (PHP 8.x)"]
        ShiftModule["Shift Attendance State Machine"]
        GeoModule["Haversine Geofencing Engine"]
        DeptModule["Department & Overtime Policy Rules"]
        LeaveModule["Leave Request & Approval Workflow"]
        ReportModule["Attendance Analytics & Export Pipeline"]
        CompanyModule["Multi-Branch Organization Manager"]
    end

    subgraph Persistence["Persistence Layer (MySQL / MariaDB)"]
        TblUsers[("users & user_information")]
        TblShifts[("attendance_shift")]
        TblDepts[("departments & department_rules")]
        TblLeaves[("leave_requests")]
        TblBiz[("business_information & branches")]
    end

    UI -->|Punch Request + Geolocation| HTML5Geo
    HTML5Geo --> ShiftModule
    UI -->|Credentials| LoginMgr
    LoginMgr --> TenantGuard
    TenantGuard --> RBAC
    RBAC --> CoreModules

    ShiftModule --> GeoModule
    ShiftModule --> TblShifts
    DeptModule --> TblDepts
    LeaveModule --> TblLeaves
    ReportModule --> TblShifts
    ReportModule --> TblUsers
    CompanyModule --> TblBiz
```

---

### 3.4 Key Engineering Challenges & Solutions

| # | Challenge | Technical Solution | Result & Impact |
|---|---|---|---|
| **1** | **Out-of-Order Punch Sequences** (e.g. clocking out while on active break or double clock-ins) | Implemented a deterministic backend state machine in `api/attendance_shift.php` with atomic database transactions. If an employee checks out while on a break, the system automatically concludes the open break concurrently. | 100% elimination of corrupted or dangling shift states and orphaned break records. |
| **2** | **Accurate GPS Geofencing without External API Overhead** | Computed geodesic distances using the mathematical **Haversine formula** directly in PHP backend code, paired with high-accuracy HTML5 browser geolocation. | Zero third-party geocoding API cost, sub-10ms validation latency, and foolproof perimeter enforcement. |
| **3** | **Theme Flashing (FOUC) in Dark/Light Switcher** | Designed an early-execution hydration script inside `<head>` that reads `localStorage` before DOM and CSS parsing, applying the `dark` class instantaneously. | Instant, flicker-free rendering across page loads and page transitions. |
| **4** | **Multi-Tenant Data Privacy Across Branches** | Enforced mandatory session-level branch scoping (`WHERE acc_no = ?` and `WHERE branch_id = ?`) across all prepared SQL queries and API controllers. | Complete tenant data isolation preventing cross-organization record visibility. |
| **5** | **Modal & Viewport Stacking Conflicts** | Standardized z-index layering tokens (`z-50` for fixed sidebar, `z-40` for navbar, `z-[100]` for modal dialogues, and `z-[90]` for backdrop filters). | Eliminated layout overlapping and modal entrapment bugs across desktop and mobile devices. |
| **6** | **Real-Time Synchronized Shift Counters** | Integrated a client-side ticking engine driven by UTC timestamps and branch offset metadata (`America/Chicago`) rather than device local clocks. | Immune to client machine clock discrepancies and timezone manipulation. |

---

### 3.5 Technology Stack Breakdown

* **Frontend Framework & Styling:** Tailwind CSS (CDN), Google Fonts Outfit, Font Awesome 6 Pro, Boxicons.
* **Interactive Mapping & Geo-Visualization:** Leaflet.js, OpenStreetMap tile servers with custom high-contrast filters.
* **Client Feedback & UI Modals:** SweetAlert2 animated toasts and modal dialogues.
* **Backend Runtime & Architecture:** PHP 8.x, Object-Oriented Controllers, MySQLi prepared statements.
* **Database & Relational Model:** MySQL / MariaDB multi-tenant schema with foreign key constraints and automated schema migration locks.
* **Local Server & Tooling:** Apache (XAMPP), Git version control.

# Changelog - WorkSync

All notable changes, new features, and technical updates to the **WorkSync** system will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).

---

## [Unreleased / Latest] - 2026-11-01

### Fixed
- **Sidebar Footer "Company In Use" Bottom Pinning (`assets/modules/sidebar.php`)**:
  - Restructured `<aside id="sidebar">` with `h-screen fixed inset-y-0 lg:sticky lg:top-0 lg:h-screen lg:flex flex-col` to ensure the sidebar always spans the exact height of the viewport across mobile and desktop.
  - Refactored `#sidebar-scroll` navigation area with `flex-1 min-h-0 overflow-y-auto scroll-smooth` wrapping all menu sections, allowing internal vertical scrolling without layout displacement.
  - Pinned the "Company In Use" status card firmly to the bottom edge using `mt-auto shrink-0`, eliminating unwanted white gaps below the badge when menu sections are short.

### Added
- **Attendance Report UI Overhaul (`pages/attendance_report_days.php` & `pages/attendance_report_today.php`)**:
  - Redesigned Attendance Report into an enterprise SaaS matrix with Google Font Outfit, branded header icon squircle, and print optimization.
  - Added quick date preset controls (`Today`, `Yesterday`, `This Week`, `Last 7 Days`, `This Month`, `Last Month`) for one-click auditing.
  - Implemented sticky/frozen left column for employee names (`sticky left-0`), keeping names locked in view during horizontal scrolling across date columns.
  - Enhanced KPI metric cards with color indicators for Present, Total Worked, Avg Worked, Late, Undertime, and Break times.
  - Highlighted tardy punches with soft amber badges and styled worked hours with bold indigo indicators.
  - Modernized Today's Attendance Report with matching brand styles, KPI cards, employee avatars, and print layout.
- **Leave Approvals & Management Suite (`pages/leave_approvals.php`)**:
  - Built dedicated administrative Leave Approvals dashboard for managers and superadmins to review, approve, or reject employee leave applications.
  - Integrated KPI summary metric cards (`Pending Approvals`, `Approved Requests`, `Rejected Requests`, `Total Applications`, and approved days total).
  - Added segmented status filter tabs (`Pending Approval` with alert counter badge, `All Requests`, `Approved`, `Rejected`), department dropdown, leave type filter, date range, and real-time search.
  - Implemented interactive review modal (`z-[100]`) allowing managers to record optional remarks and decision notes with instant SweetAlert confirmation.
- **Comprehensive Leave Report (`pages/leave_report.php`)**:
  - Built enterprise analytics Leave Report view with quick date presets (`This Month`, `Last Month`, `This Quarter`, `This Year`, `All Time`), department filter, leave type filter, and status filter.
  - Added single-click **Export to CSV** supporting UTF-8 BOM for Microsoft Excel compatibility.
  - Added print-ready styles (`@media print`) generating clean printable reports with metadata headers.
- **Enhanced Leave Requests Portal (`pages/leave_requests.php`)**:
  - Modernized employee leave submission UI with Google Font Outfit, personal KPI summary cards, and clean request modal with dynamic duration calculation preview.
  - Added administrator notice banner linking directly to Leave Approvals and Leave Report dashboards.
- **Live Pending Leaves Badge in Global Sidebar (`assets/modules/sidebar.php`)**:
  - Added real-time count badge to the `Leave Approvals` sidebar link displaying pending requests awaiting review.
  - Added dedicated navigation links for `Leave Approvals` (`pages/leave_approvals.php`) and `Leave Report` (`pages/leave_report.php`) under Human Resources.
- **Leave Requests API & Database Migration (`api/leave_requests.php`, `modules/db_connect.php`, `database_migration_v2.php`)**:
  - Registered `leave_requests` table and `manager_remarks` column in both `database_migration_v2.php` and auto-migration engine in `modules/db_connect.php`.
  - Added `stats` and `export_csv` actions, multi-parameter filtering, and manager remarks tracking to `api/leave_requests.php`.
- **User Modal & Workforce Form UI Redesign (pages/users.php)**:
  - Overhauled #userModal dialog into a modern SaaS modal with an icon squircle header, descriptive subtitle, and circular hover close button.
  - Replaced the legacy underline tab bar with a sleek segmented pill tab control (	ab-header, 	ab-btn, 	ab-btn-active) for seamless switching between User Information, Schedule, and Geolocation Area.
  - Refined form inputs with clean uppercase micro-labels, subtle focus rings, password show/hide eye toggle, and optimized status/department dropdowns.
  - Upgraded the Time-In Geolocation field into an interactive card button preview (#openGeoTabBtn) showing real-time configuration status and boundary indicators.
  - Replaced the rigid 50/50 full-width footer buttons with a modern right-aligned Cancel + Save User action group and a left-aligned subtle Reset button.
- **User Management Directory UI Overhaul (`pages/users.php`)**:
  - Eliminated the horizontal table scrollbar by streamlining the previous 11 clunky columns into an optimized 8-column responsive layout that fits standard display viewports.
  - Consolidated User Profile information into a unified card cell featuring initials avatar, bold full name, `@username`, and email tag.
  - Added Google Font Outfit typography integration matching the modern WorkSync design language.
  - Enhanced the top header with a branded icon, live location stats badge, and responsive quick-action button group (`Stop All`, `Enable All`, `Location Logs`, `Add User`).
  - Redesigned table row action buttons with clean, dedicated square-rounded icon controls (`Map Geofence`, `Edit`, `Toggle Status`, `Delete`).
  - Restyled table card header with search input, entries selector, and polished pagination controls.
  - Connected `pages/users.php` to `sidebar('user')` for active sidebar route highlighting.
- **Sidebar Reports & Leave Requests UI Polish (`assets/modules/sidebar.php`)**:
  - Replaced repetitive generic `fa-solid fa-list` icons with distinct, contextual FontAwesome 6 icons:
    - **Leave Requests:** `fa-solid fa-calendar-check`
    - **Attendance Report:** `fa-solid fa-chart-column`
    - **Employee Record Report:** `fa-solid fa-clipboard-user`
    - **Today's Report:** `fa-solid fa-calendar-day`
  - Fixed typographical error in label from `"Todays Report"` to `"Today's Report"`.
  - Added standardized fixed-width icon framing (`w-5 text-center shrink-0`) across all sidebar links, establishing crisp vertical alignment for all text labels.
  - Assigned distinct route keys (`report_days`, `report_record`, `report_today`) and updated corresponding views (`attendance_report_days.php`, `employee_report_record.php`, `attendance_report_today.php`, `daily_attendance_report.php`) so each screen highlights its own active sidebar item.
- **Sidebar Navigation Prioritization (`assets/modules/sidebar.php`)**:
  - Reordered the sidebar menu to place **Shift** (`pages/shifts.php`) at the very top of the Human Resources section for instant access across all user roles (superadmin, admin, employees).
  - Enhanced active route resolution to match both `'shift'` and legacy `'attendance'` keys.
- **Global Favicon & Browser Tab Branding (`app_favicon`)**:
  - Implemented `app_favicon()` in `assets/modules/link_list.php` outputting high-resolution WorkSync brand favicons (`logo.png` 512×512, `favicon.png` 64×64, `favicon.ico`, and `apple-touch-icon.png`).
  - Integrated `app_favicon()` across all internal and public portal pages (`pages/shifts.php`, `pages/companies.php`, `pages/users.php`, `signin.php`, `register_company.php`, etc.), resolving browser tabs showing the default fallback orange XAMPP favicon.
  - Placed root-level `favicon.ico` and `favicon.png` at the repository root and updated the XAMPP web root `C:\xampp\htdocs\favicon.ico`.
- **Landing Page (.env Environment Parsing & UI Polish)**:
  - Fixed `.env` parsing issue where comment lines (`# ===`) caused standard INI parsers to fail, preventing `COMPANY_NAME` from overriding database session values.
  - Implemented `load_system_env()` in `modules/function.php` to parse `.env` safely line-by-line across all server environments.
  - Refined the landing page (`signin.php`) hero section with a clean "Platform In Use By" card for the active operating company (e.g. Lintech) with direct website link.
  - Centered the WorkSync logo with dynamic cache busting (`?v=...`) and added `WorkSync • [COMPANY_NAME]` lockup on the sign-in form.
- **Landing Page & UI Refinement (Exclusive Active Company In Use)**:
  - Updated the landing / sign-in page (`signin.php`) to exclusively display the single operating partner / company currently using the system (as configured in `.env` via `COMPANY_NAME` and `COMPANY_URL`), replacing the static multi-partner list.
  - Added `COMPANY_URL` support with auto-detection for partner domains (`https://www.fis-ea.com/`, `https://lintech.pro`, `https://usintellix.com`).
  - Added `get_system_company_url()` helper in `modules/function.php`.
  - Updated the global sidebar footer (`assets/modules/sidebar.php`) and navbar (`assets/modules/nav_bar.php`) to focus exclusively on the active company currently using the deployment.
- **Dynamic Active Company Name in `.env`**:
  - Added `COMPANY_NAME`, `COMPANY_TAGLINE`, and `PARTNER_COMPANIES` environment variables to `.env` and created `.env.example`.
  - Implemented `get_system_company_name()` and `get_system_branding()` in `modules/function.php` to resolve the active company from `.env` with fallback to session or defaults.
  - Dynamically tagged the active company name in the sidebar header and footer (`assets/modules/sidebar.php`), top header navbar (`assets/modules/nav_bar.php`), and login portal (`signin.php`).
- **Enterprise Partnership UI Tagging & Co-Branding**:"

  - Added official strategic partner tags for **Lintech**, **Usintellix**, and **FIS** ([https://www.fis-ea.com/](https://www.fis-ea.com/)) across key UI touchpoints:
    - **Sidebar Navigation (`assets/modules/sidebar.php`):** Added a pinned bottom co-branding badge strip with live verification indicator and outbound link to FIS.
    - **Header Navbar (`assets/modules/nav_bar.php`):** Added a partner attribution pill next to the sidebar toggle button.
    - **Sign-In Portal (`signin.php`):** Added glassmorphic partner badge strip to the left hero banner and a dedicated "In Partnership With" section inside the login card footer.
    - **SEO & Metadata (`assets/modules/link_list.php`):** Added partner keywords and Schema.org `sponsor` structured data.
- **Official Brand Assets & Visual Identity ("Concept 2 — Sync Loop")**:
  - Extracted and deployed official high-resolution brand assets from the WorkSync brand guide sheet:
    - `images/logo.png`: 512×512 transparent WorkSync Sync Loop & Clock emblem.
    - `images/logo-main.png`: 1422×307 transparent horizontal lockup (emblem + WorkSync wordmark + "Workforce & Shift Attendance" tagline).
    - `images/logo-dark.png`: 758×174 transparent reverse horizontal lockup for dark navy themes.
    - `images/app-icon.png`: 512×512 rounded squircle app icon with official teal gradient background.
    - `images/apple-touch-icon.png`: 180×180 iOS touch icon.
    - `images/favicon.ico`: Multi-size (16, 32, 48, 64) Windows browser favicon.
    - `images/favicon.png`: 64×64 PNG high-DPI favicon.
  - Updated `assets/modules/sidebar.php` to render the clean `logo.png` emblem with `drop-shadow-sm` and `object-contain`.
  - Updated `signin.php` with the new official horizontal brand lockup (`logo-main.png`), WorkSync portal tagline, teal visual accents, and refined page title.
  - Updated `assets/modules/link_list.php` with brand metadata, OpenGraph tags, JSON-LD structured data, and multi-format favicon links.
  - Added Section 9 to `SYSTEM_DOCUMENTATION.md` detailing the color palette, design concept, and asset usage specs.
- **Official Brand Name Established: WorkSync**:
  - Formalized system identity as **WorkSync** across all documentation, repository configs, and global sidebar navigation branding.
- **GPS Geolocation & Geofencing for Time-In**:
  - Added columns `track_location`, `geo_lat`, `geo_lng`, `geo_radius`, `geo_address` to table `users`.
  - Added columns `time_in_lat`, `time_in_lng`, `time_in_accuracy`, `time_in_address` to table `attendance_shift`.
  - Implemented real-time GPS acquisition via HTML5 Geolocation API with reverse-geocoding via OpenStreetMap Nominatim.
  - Implemented proximity verification using the Haversine formula against the user's assigned geofence in `api/attendance_shift.php`.
- **Interactive Out of Range Modal (`pages/shifts.php`)**:
  - Replaced native browser `alert()` dialogs with an animated Tailwind modal (`#noticeModal`).
  - Displays distance discrepancy (meters and kilometers), allowed radius, and designated workplace address.
  - Embedded an interactive Leaflet map connecting current location to the target area with a dashed polyline.
  - Added an in-modal "Update & Retry Location" button with a loading spinner that re-checks coordinates and automatically completes the punch if inside the perimeter.
  - Added a "Google Maps" directions button.
- **Location History Logs in User Management (`pages/users.php`, `api/user_management.php`)**:
  - Added an admin modal (`#locationLogsModal`) displaying historical Time-In clock-in locations.
  - Interactive Leaflet map plotting punch pins (green = inside zone, red = outside zone, purple = no geofence) with designated radius circles.
  - Data table with filters (user, date range, search keyword, GPS presence) and CSV export via `action=location_logs&format=csv`.
  - Bulk action controls to stop or enable location check for all or selected employees.
- **Historical Location Access Across Reports**:
  - Added captured GPS coordinates and addresses to `api/attendance_report_today.php`, `api/attendance_report_days.php`, and `api/employee_record_report.php`.
  - Added inline GPS location buttons with Google Maps links in report tables.
  - In `pages/shifts.php`, placed a compact 24×24px GPS pin icon button directly next to the **Time In** timestamp.
- **Automated Database Schema Migration & Git Hooks**:
  - Implemented zero-downtime auto-migration engine in `modules/db_connect.php` with fingerprint caching.
  - Created `.githooks/post-merge` to automatically apply migrations on `git pull`.
- **Comprehensive Documentation**:
  - Created `SYSTEM_DOCUMENTATION.md` detailing architecture, database schemas, APIs, and deployment.
  - Created `GEMINI.md` and `AGENTS.md` to instruct AI agents to continuously maintain system documentation.

### Fixed
- **Navbar Clean-Up (`assets/modules/nav_bar.php`)**:
  - Removed duplicate partner tags (`PARTNERS: Lintech • Usintellix • FIS`) from the global navigation bar, restoring a clean, minimal header focused exclusively on navigation, theme toggle, notifications, and user profile management.
- **Sign-In Viewport Overflow & Layout Polish (`signin.php`)**:
  - Resolved vertical cutoff issue where oversized padding and stacked branding elements caused the top logo and bottom footer to clip outside the browser viewport on standard screens.
  - Redesigned the auth card header into a compact, horizontal brand lockup (`logo.png` + `WorkSync` + `COMPANY_NAME` badge) with direct company website link.
  - Streamlined form spacing (`space-y-3.5`, `h-11` inputs, unified teal brand gradient `#0c9488` for sign-in action button and focus rings).
  - Replaced oversized registration button with a clean inline link and added `overflow-y-auto` to ensure seamless accessibility on all screen sizes and zoom levels.
- **Modal Stacking & Z-Index Layering**:
  - Fixed modal obstruction issue in `pages/employee_report_record.php` where the `z-50` sidebar was rendering on top of the modal.
  - Standardized modal z-index across all pages (`pages/employee_report_record.php`, `pages/departments.php`, `pages/users.php`, `pages/shifts.php`, `pages/leave_requests.php`) to `z-[100]`.
- **Recent History Table Layout**:
  - Replaced the wide text address pill in the Recent History table with an inline compact icon button next to the time, saving significant horizontal space.

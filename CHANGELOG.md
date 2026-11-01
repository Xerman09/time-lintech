# Changelog - WorkSync

All notable changes, new features, and technical updates to the **WorkSync** system will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).

---

## [Unreleased / Latest] - 2026-11-01

### Added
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
- **Modal Stacking & Z-Index Layering**:
  - Fixed modal obstruction issue in `pages/employee_report_record.php` where the `z-50` sidebar was rendering on top of the modal.
  - Standardized modal z-index across all pages (`pages/employee_report_record.php`, `pages/departments.php`, `pages/users.php`, `pages/shifts.php`, `pages/leave_requests.php`) to `z-[100]`.
- **Recent History Table Layout**:
  - Replaced the wide text address pill in the Recent History table with an inline compact icon button next to the time, saving significant horizontal space.

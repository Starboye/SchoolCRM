# SchoolCRM

SchoolCRM is a PHP/MySQL school management platform with role-based workflows for **students**, **teachers**, and **administrators**.

## 1) Project Structure (Reorganized)

The repository is now grouped by domain responsibility:

- `admin/` → Modern admin module (governance, approvals, analytics, security, planning).
- `teacher/` → Teacher workflows (attendance, marks, homework, announcements, profile).
- `student/` → Student self-service area (dashboard, attendance, homework, marks, notifications).
- `modules/` → Reorganized legacy root pages grouped by capability:
  - `modules/dashboards/` → legacy dashboard implementations.
  - `modules/student/academic/` → fees, timetable, report cards.
  - `modules/communication/` → announcements and homework feeds.
  - `modules/common/account/` → account/profile/logout/password pages.
- `backoffice/` → Authentication/session backend endpoints.
- `forms/` → Form processors and AJAX endpoints.
- `config/` → Database connection setup.
- `middleware/` → Access guards.
- `assets/` → shared frontend assets.
- `docs/` → detailed product and feature documentation.

For backwards compatibility, original root URLs remain available as lightweight wrappers.

## 2) Getting Started

1. Install and run a PHP server (Apache/Nginx or `php -S`).
2. Create the MySQL database (`asimos`) and import schema files from `admin/schema/` plus `database/migrations/`. Keep any full data dump in a private local folder; do not commit dumps or `docs/DEMO_CREDENTIALS.md`.
3. Copy `.env.example` to `.env` and set DB credentials. Leave `TRUSTED_PROXIES` as localhost unless a known reverse proxy terminates HTTPS.
4. Open `index.php` and log in with one of the supported roles.

## 3) Documentation

- **Documentation hub (start here):** `docs/README.md`
- **Full detailed documentation:** `docs/PROJECT_DOCUMENTATION.md`
- Editable Word document: `docs/PROJECT_DOCUMENTATION_EDITABLE.rtf`
- Functional documentation: `docs/FUNCTIONALITIES.md`
- File organization and routing map: `docs/STRUCTURE.md`
- New-user setup and usage guide: `docs/USER_GUIDE.md`


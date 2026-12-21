SMART HEALTH CAMP MANAGEMENT SYSTEM (VTU 3RD SEM MINI PROJECT)
Upgraded PHP 8 + MySQL (XAMPP) Application — 100% Offline Ready
================================================================

REQUIREMENTS
- XAMPP (Apache + MySQL)
- PHP 8.0 or newer (included with modern XAMPP)
- Any modern web browser (Chrome, Edge, Firefox)

INSTALLATION STEPS (5 MINUTES)
1. Install and open XAMPP Control Panel.
2. Start both "Apache" and "MySQL".
3. Copy the entire folder:
     smart_health_camp_management_system
   into:
     C:\xampp\htdocs\
4. Open phpMyAdmin in your browser:
     http://localhost/phpmyadmin
5. Click "Import" -> choose "database.sql" from inside the project folder
   -> click "Go". (Creates database: smart_health_camp with 5 tables.)
6. Load ready-made demo data (uses PHP's native password_hash()):
     http://localhost/smart_health_camp_management_system/seed.php
   Click "Load Demo Accounts & Sample Camps".
7. Open the application:
     http://localhost/smart_health_camp_management_system/

DEMO LOGIN CREDENTIALS (created by seed.php)
- Admin   : admin@healthcamp.local   /  Admin@123
- Doctor  : ananya@healthcamp.local  /  Doctor@123
- Doctor  : karthik@healthcamp.local /  Doctor@123
- Patient : gagan@healthcamp.local   /  Patient@123
- Patient : priya@healthcamp.local   /  Patient@123
- Patient : rohan@healthcamp.local   /  Patient@123

(You can also register a brand-new patient account from Register.)

KEY FEATURES
- Public Landing Page with live database stats and featured upcoming camps
- Searchable & filterable Health Camps directory with capacity progress bars
- Secure role-based authentication (Admin, Doctor, Patient)
- Patient Dashboard:
  * One-click camp booking with transaction-safe capacity & duplicate checks
  * Sequential queue token number + unique token code (e.g. SHC-001-002)
  * Printable Appointment Token Slip with offline Code-39 SVG barcode
  * Appointment cancellation (for Booked slots)
  * Digital Health Checkup Report with Print / Save PDF support
  * Post-camp Star Rating & Feedback submission
- Doctor Dashboard:
  * Filter queue by camp, status, patient name, phone, or token code
  * Quick patient "Check In" action
  * Clinical entry form with BP, Heart Rate, Blood Sugar, Temp, Weight, Height
  * Live JavaScript + server-side BMI auto-calculation & category badge
  * Notes, Prescription, Follow-up Date (supports editing saved records)
- Admin Dashboard:
  * Live KPI cards (Camps, Patients, Doctors, Bookings, Records, Avg Rating)
  * Offline visual bar charts (Bookings per Camp & Status Breakdown)
  * Full Camp CRUD: Create, Edit (edit_camp.php), Status Update, Delete
  * Assign Lead Doctors to camps & manage capacity
  * Search users, promote Patient -> Doctor (with specialization) or demote
  * View patient feedback ratings
  * One-click Excel-ready CSV exports (Camps, Bookings, Health Records)

SECURITY FEATURES INCLUDED
- Prepared PDO statements (prevents SQL Injection)
- htmlspecialchars() output escaping (prevents XSS)
- CSRF token verification on all state-changing POST forms
- password_hash() / password_verify() bcrypt password storage
- session_regenerate_id(true) on login + HttpOnly/SameSite session cookies
- Role-based access control on every protected endpoint
- CSV formula-injection neutralization in export.php

PROJECT STRUCTURE
- database.sql          MySQL schema (5 normalized tables)
- config.php            DB connection, CSRF, auth guards, BMI & helpers
- seed.php              One-click demo data loader (delete in production)
- style.css             Responsive offline healthcare UI + print CSS
- includes/header.php   Shared navigation bar & flash message banner
- includes/footer.php   Shared footer
- includes/barcode.php  Pure-PHP offline Code-39 SVG barcode generator
- index.php             Landing page with live stats
- camps.php             Searchable camp directory
- register.php          Patient registration
- login.php             Role-based login
- logout.php            Secure session logout
- patient.php           Patient dashboard (book, cancel, feedback)
- slip.php              Printable token slip with SVG barcode
- record.php            Printable digital health checkup report
- doctor.php            Doctor queue dashboard with check-in & filters
- add_record.php        Vitals entry form with live BMI calculator
- admin.php             Admin dashboard with charts, CRUD & user roles
- edit_camp.php         Edit existing health camp
- export.php            Admin CSV report exporter
- VTU_PROJECT_REPORT.md Complete 3rd-sem mini project report & viva guide

IMPORTANT ACADEMIC NOTES
- Delete or disable seed.php before any real-world deployment.
- Do not enter real patient medical data into this educational prototype.
- If your XAMPP MySQL root account has a password, update $dbpass in config.php.

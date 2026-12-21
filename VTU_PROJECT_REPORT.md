# Smart Health Camp Management System
**VTU 3rd Semester Mini Project Report Draft**

---

## 1. Abstract
The **Smart Health Camp Management System** is a web-based healthcare management application designed to digitize and streamline community health camps. Traditional health camps rely on paper registers, manual queue tokens, and handwritten checkup slips, resulting in long waiting times, lost records, and poor visibility for organizers. Built with **PHP 8, MySQL, HTML5, CSS3, and JavaScript** (deployable offline on XAMPP), this system provides dedicated role-based portals for **Administrators, Doctors, and Patients**. Patients can discover camps, book slots online, receive printable barcode token slips, view digital vitals reports with automatic BMI analysis, and submit feedback. Doctors can manage queues, record vitals and prescriptions, and mark checkups complete. Administrators can create and manage camps, assign doctors, monitor live analytics, and export Excel-ready CSV reports.

---

## 2. Problem Statement & Objectives

### Problem Statement
Manual organization of college and community health camps causes:
- Overcrowding and disorganized queues due to lack of online slot booking.
- Duplicate bookings and difficulty enforcing venue capacity.
- Lost or unreadable handwritten vitals and prescription slips.
- No centralized dashboard or reporting for camp organizers.

### Objectives
1. Provide a clean, responsive online portal for camp discovery and slot booking.
2. Automatically generate sequential queue token numbers and printable barcode passes.
3. Enable doctors to record structured vitals, compute BMI automatically, and issue prescriptions.
4. Provide administrators with camp CRUD, doctor assignment, role management, visual analytics, and CSV exports.
5. Enforce web security best practices (prepared statements, CSRF protection, password hashing, XSS escaping, and role-based access control).

---

## 3. System Requirements

| Category | Requirement |
|---|---|
| **Frontend** | HTML5, CSS3 (Responsive + Print CSS), Vanilla JavaScript |
| **Backend** | PHP 8.0+ (PDO extension) |
| **Database** | MySQL 8.0 / MariaDB (via XAMPP) |
| **Web Server** | Apache HTTP Server (XAMPP) |
| **OS Support** | Windows / Linux / macOS |
| **Browser** | Chrome, Edge, or Firefox (100% offline — no external CDN required) |
| **Hardware (Min)** | Dual-core CPU, 4 GB RAM, 500 MB free disk space |

---

## 4. System Architecture

```mermaid
flowchart LR
  P["Patient Browser"] --> AP["Apache / PHP 8"]
  D["Doctor Browser"] --> AP
  A["Admin Browser"] --> AP
  AP --> CFG["config.php (Auth, CSRF, PDO, BMI Helpers)"]
  CFG --> DB[("MySQL: smart_health_camp")]
  AP --> BAR["includes/barcode.php (Code-39 SVG)"]
  AP --> EXP["export.php (CSV Reports)"]
```

---

## 5. Entity-Relationship (ER) Diagram

```mermaid
erDiagram
  USERS ||--o{ CAMPS : "creates / leads"
  USERS ||--o{ APPOINTMENTS : "books"
  CAMPS ||--o{ APPOINTMENTS : "has"
  APPOINTMENTS ||--o| HEALTH_RECORDS : "produces"
  USERS ||--o{ HEALTH_RECORDS : "records (doctor)"
  CAMPS ||--o{ FEEDBACK : "receives"
  USERS ||--o{ FEEDBACK : "submits"

  USERS {
    int id PK
    varchar name
    varchar email UK
    varchar password
    enum role "admin | doctor | patient"
    varchar phone
    enum gender
    smallint age
    varchar specialization
  }

  CAMPS {
    int id PK
    varchar title
    text description
    date camp_date
    time camp_time
    varchar location
    varchar services
    int max_capacity
    int doctor_id FK
    enum status "Upcoming | Ongoing | Completed | Cancelled"
    int created_by FK
  }

  APPOINTMENTS {
    int id PK
    int patient_id FK
    int camp_id FK
    int token_no
    varchar token_code UK
    enum status "Booked | Checked In | Completed | Cancelled"
  }

  HEALTH_RECORDS {
    int id PK
    int appointment_id FK, UK
    varchar blood_pressure
    smallint heart_rate
    varchar blood_sugar
    decimal temperature
    decimal weight
    decimal height
    decimal bmi
    varchar bmi_category
    text notes
    text prescription
    date follow_up_date
    int doctor_id FK
  }

  FEEDBACK {
    int id PK
    int camp_id FK
    int patient_id FK
    tinyint rating
    text comments
  }
```

### Normalization Note
The schema satisfies **Third Normal Form (3NF)**:
- **1NF**: All columns hold atomic values (no repeating groups).
- **2NF**: Every non-key attribute depends on the full primary key (`id` surrogate PK on every table; unique constraints enforce business rules).
- **3NF**: No transitive dependencies — patient details stay in `users`, camp metadata in `camps`, queue data in `appointments`, vitals in `health_records`, and ratings in `feedback`.

---

## 6. Data Flow (Level 0 Summary)
1. **Patient** registers → logs in → searches camps → books slot → receives **Token Slip (Barcode)** → attends camp → views/prints **Digital Health Report** → submits **Rating & Feedback**.
2. **Doctor** logs in → views assigned queue → checks in patient → enters vitals & prescription (live BMI) → saves record (auto-marks appointment `Completed`).
3. **Admin** logs in → creates/edits camps → assigns doctors → manages user roles → views analytics charts → exports CSV reports.

---

## 7. Modules Description

| Module | File(s) | Responsibility |
|---|---|---|
| Core & Security | `config.php`, `database.sql` | PDO connection, CSRF tokens, session hardening, XSS escaping, BMI calculator |
| Shared UI | `includes/header.php`, `includes/footer.php`, `style.css` | Responsive role-aware navbar, alerts, cards, charts, print CSS |
| Offline Barcode | `includes/barcode.php`, `slip.php` | Pure-PHP Code-39 SVG barcode pass generator for queue tokens |
| Public & Auth | `index.php`, `camps.php`, `register.php`, `login.php`, `logout.php`, `seed.php` | Landing stats, search/filter camps, registration, auth, demo loader |
| Patient Portal | `patient.php`, `record.php`, `slip.php` | Booking with capacity lock, cancellation, token pass, report view, feedback |
| Doctor Portal | `doctor.php`, `add_record.php` | Queue filter, check-in, vitals entry with live JS BMI calculation |
| Admin Portal | `admin.php`, `edit_camp.php`, `export.php` | KPI stats, bar charts, camp CRUD, user role promotion, CSV export |

---

## 8. Key Security Highlights
- **SQL Injection Prevention**: 100% parameterized PDO prepared statements (`ATTR_EMULATE_PREPARES => false`).
- **XSS Prevention**: Output escaping via `h()` (`htmlspecialchars` with `ENT_QUOTES`).
- **CSRF Protection**: Random per-session token checked with `hash_equals()` on every POST action.
- **Password Security**: `password_hash()` (bcrypt) and `password_verify()`.
- **Session Hardening**: `HttpOnly`, `SameSite=Lax`, and `session_regenerate_id(true)` on login.
- **Concurrency Safety**: MySQL transaction + `SELECT ... FOR UPDATE` when booking slots to prevent overbooking or duplicate token numbers.
- **CSV Injection Guard**: Leading `=`, `+`, `-`, `@` characters are escaped in `export.php`.

---

## 9. Sample Test Cases

| TC ID | Test Scenario | Input | Expected Result | Status |
|---|---|---|---|---|
| TC-01 | Patient Registration | Valid name, unique email, 8+ char password | Account created, redirected to Login | Ready |
| TC-02 | Duplicate Email | Existing email on register | Friendly error shown | Ready |
| TC-03 | Invalid Login | Wrong password | Error message, no session started | Ready |
| TC-04 | Camp Booking | Book upcoming camp with open slots | Token assigned (`SHC-00X-00Y`), slip available | Ready |
| TC-05 | Duplicate Booking | Book same camp twice | Blocked with warning message | Ready |
| TC-06 | Capacity Limit | Camp bookings == `max_capacity` | Booking rejected as Full | Ready |
| TC-07 | Unauthorized Access | Patient opens `admin.php` or another patient's `record.php` | HTTP 403 Access Denied | Ready |
| TC-08 | Live BMI Calculation | Weight `66 kg`, Height `173 cm` | Displays `22.1` (`Normal`) | Ready |
| TC-09 | Doctor Check-In & Record | Check in → save vitals | Status moves `Booked` → `Checked In` → `Completed` | Ready |
| TC-10 | Offline Token Slip | Open `slip.php?id=...` and click Print | Crisp printable slip with Code-39 SVG barcode | Ready |
| TC-11 | Admin CSV Export | Click Export Records CSV | Downloads UTF-8 CSV readable in Excel | Ready |
| TC-12 | Post-Camp Feedback | Rate completed camp 5 stars | Saved and updates Admin Avg Rating KPI | Ready |

---

## 10. Conclusion & Future Enhancements

### Conclusion
The Smart Health Camp Management System successfully replaces error-prone manual workflows with an intuitive, secure, offline-capable web platform suitable for colleges, NGOs, and community health drives.

### Future Enhancements
- SMS / Email reminders for upcoming appointments and follow-up dates.
- Camera-based barcode/QR scanner at the reception desk for one-tap check-in.
- Multi-language support (English, Kannada, Hindi) for rural outreach camps.
- Medicine inventory tracking and stock-level alerts.
- Dedicated server-side PDF generation and automated encrypted backups.

---

## 11. Expected Viva Questions & Quick Answers

1. **Why did you use PHP + MySQL with PDO instead of `mysqli`?**
   PDO supports clean prepared statements across multiple databases, enforces exceptions cleanly (`ERRMODE_EXCEPTION`), and supports transactions easily.
2. **How do you prevent SQL injection?**
   Every dynamic query uses parameterized prepared statements with placeholders (`?`) and `ATTR_EMULATE_PREPARES => false`.
3. **How do you prevent two patients from getting the same token number or exceeding capacity?**
   In `patient.php`, booking runs inside a MySQL transaction with `SELECT ... FOR UPDATE` locking the camp row until the token is inserted and committed.
4. **What is CSRF and how did you stop it?**
   Cross-Site Request Forgery tricks a logged-in user's browser into sending an unwanted POST request. Every form embeds a secret session token verified with `hash_equals()`.
5. **How are passwords stored?**
   Using PHP's `password_hash($password, PASSWORD_DEFAULT)` (bcrypt with random salt) and verified with `password_verify()`. Plaintext passwords are never stored.
6. **How is BMI calculated?**
   `BMI = weight(kg) / (height(m))^2`. Both live JavaScript (for preview) and PHP `calculate_bmi()` (authoritative server value) compute and categorize it.
7. **Is the database normalized?**
   Yes, up to 3NF across 5 tables: `users`, `camps`, `appointments`, `health_records`, and `feedback`.
8. **How does the barcode work without internet?**
   `includes/barcode.php` implements Code-39 encoding directly in PHP and outputs an inline SVG — zero external APIs or CDNs.
9. **What happens if a camp is deleted?**
   Foreign keys use `ON DELETE CASCADE` on `appointments` and `feedback`, keeping referential integrity automatically.
10. **What is the difference between Authentication and Authorization here?**
    Authentication verifies identity (`login.php` + `password_verify`). Authorization verifies permissions (`require_role('admin')`, ownership checks in `record.php` / `slip.php`).

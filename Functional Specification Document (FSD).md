# Functional Specification Document (FSD)
**Project Name:** Automated Student Financial Aid Application & Preliminary Assessment System  
**Document Version:** 2.1 (Tech Stack: Native PHP, HTML/CSS/Vanilla JS, SQLite)  
**Date:** December 14, 2026  

---

## 1. Introduction & Technical Architecture

### 1.1 Document Purpose
This Functional Specification Document (FSD) outlines the technical details, directory structure, SQLite database schema, business rules, and interface specifications required to build the student financial aid web application using a **Native PHP, HTML/CSS/Vanilla JS, and SQLite** architecture.

### 1.2 Technology Stack & Rationale
* **Backend:** PHP 8.x (Native / framework-free) utilizing the `PDO_SQLITE` extension.
* **Frontend:** HTML5, CSS3 (or Tailwind CSS / Bootstrap 5 CDN for rapid styling), and Vanilla JavaScript (ES6+ for client-side validation and interactive UI behaviors).
* **Database:** SQLite 3 (single-file database stored at `database/scholarship.sqlite`).
* **Web Server:** PHP Built-in Web Server (`php -S localhost:8000 -t public`) for effortless local execution and demonstration without complex server configuration.
* **Rationale:** A scale of ~1,000 students and 1 assessor is comfortably handled by SQLite with zero configuration overhead, enabling evaluators to run and test the application locally within seconds.

### 1.3 Project Directory Structure
```text
student-aid-app/
├── config/
│   └── database.php          # PDO SQLite connection & auto-initialization of table schemas
├── database/
│   ├── scholarship.sqlite    # SQLite database file (auto-generated)
│   └── seed.php              # Dummy data generator script (100 students + 1 assessor)
├── includes/
│   ├── functions.php         # Sanitization helpers, currency formatting, & scoring engine
│   └── auth_check.php        # PHP Session authentication middleware for assessors
├── uploads/
│   ├── sample_sktm.pdf       # Sample document file linked to seeded dummy records
│   └── documents/            # Storage directory for student-uploaded documents
├── public/                   # Web document root
│   ├── index.php             # Student application submission form
│   ├── track.php             # Student application status tracking page
│   ├── login.php             # Assessor login page
│   ├── logout.php            # Assessor session termination script
│   ├── dashboard.php         # Assessor main dashboard (metrics & ranked applicant table)
│   ├── detail.php            # Application details, document preview, & decision form
│   ├── view_doc.php          # Secure file-serving endpoint for files inside uploads/
│   └── assets/
│       ├── style.css         # Custom styling rules
│       └── app.js            # Form validation, number formatting, & UI interactivity
└── README.md                 # Project documentation per deliverables
```

---

## 2. System Workflow

```text
[Student Opens index.php, Fills Form & Uploads SKTM]
                        │
                        ▼
[Client-Side (JS) & Server-Side (PHP) Validation] ──(Invalid)──► [Display Error Alert]
                        │ (Valid)
                        ▼
[NISN Check: SELECT * FROM applications WHERE nisn = ?]
                        │
          ┌─────────────┼─────────────┐
          ▼             ▼             ▼
    (Not Exist)    (Exist, Status    (Exist, Status
                    = AID_REJECTED)    != AID_REJECTED)
          │             │             │
          ▼             ▼             ▼
    [Normal       [Update Existing   [Show Message:
     Insert]       Row with New      "Please contact
                   Data, Recalculate  assessor if you
                   Score]             want to update
                                      your request
                                      information"]
          │             │             │
          └─────────────┼─────────────┘
                        ▼
[Save File to /uploads/documents/ (Simulated)]
                        │
                        ▼
[PHP Scoring Engine Calculates Score (0-100)]
                        │
                ┌───────┴───────┐
                ▼               ▼
         (Score >= 70)     (Score < 70)
         Recommendation:   Recommendation:
         "Recommended for  "Not
          Home Survey"      Recommended"
                │               │
                └───────┬───────┘
                        ▼
          [Insert/Update Record into SQLite DB]
                        │
                        ▼
[Assessor Logs In (login.php) -> Opens dashboard.php]
                        │
                        ▼
[Assessor Opens detail.php -> Inspects File via view_doc.php]
                        │
                        ▼
[Updates Status via Form POST (Survey / Approved / Rejected)]
```

---

## 3. Detailed Functional Specifications

### 3.1 Student Module (Public Pages)

#### **FSD-01: Aid Application Form (`public/index.php`)**
* **Request Methods:** `GET` (renders the form) & `POST` (processes submission with `enctype="multipart/form-data"`).
* **NISN Duplicate Handling Logic:**
  1. On valid form submission, check `SELECT * FROM applications WHERE nisn = ?`
  2. **If no record found:** Proceed with normal INSERT
  3. **If record exists AND `current_status = 'AID_REJECTED'`:** 
     - UPDATE existing row with new form data
     - Recalculate score using `calculateEligibilityScore()`
     - Replace uploaded documents (delete old files if new ones uploaded)
     - Reset `current_status` to `PENDING_REVIEW`
     - Clear `assessor_notes`
  4. **If record exists AND `current_status != 'AID_REJECTED'`:**
     - Show error: "Please contact assessor if you want to update your request information"
     - Do NOT save new data

* **Input Specifications & Server-Side Validation (PHP):**

| Field Name (`name`) | Input Type | Required | Server-Side Validation Rules (PHP) |
| :--- | :--- | :---: | :--- |
| `nisn` | Text | Yes | `preg_match('/^[0-9]{10}$/', $nisn)` |
| `full_name` | Text | Yes | `strlen(trim($name)) >= 3`, sanitized via `htmlspecialchars()` |
| `grade_class` | Select | Yes | Whitelisted class options (e.g., X-A, XI-IPA-1, XII-IPS-2) |
| `phone_number` | Text | Yes | `preg_match('/^[0-9]{10,14}$/', $phone)` |
| `parent_income` | Number | Yes | `filter_var($income, FILTER_VALIDATE_INT)` and `>= 0` (in IDR/month) |
| `dependents_count` | Number | Yes | `filter_var($dep, FILTER_VALIDATE_INT)` and `>= 1` |
| `housing_status` | Select | Yes | Whitelist: `KONTRAK`, `MILIK_SEDERHANA`, `MILIK_LAYAK` |
| `has_sktm` | Radio | Yes | Value `1` (Yes) or `0` (No) |
| `sktm_document` | File | Yes (if `has_sktm == 1`) | Allowed extensions (`pdf`, `jpg`, `jpeg`, `png`), MIME type check (`finfo_file`), max size `2 MB` |
| `supporting_doc` | File | Optional | Same validation rules as `sktm_document` (Payslip / Family Card) |

* **Supporting Document Simulation Behavior:**
  * Validated files are moved using `move_uploaded_file()` with a unique hashed/prefixed filename (e.g., `SKTM_<NISN>_<timestamp>.pdf`) outside the `public/` directory (`uploads/documents/`).
  * The system does **not** perform OCR or external government API verification; document authenticity is verified visually by the assessor.
  * On UPDATE (rejected case), old document files are deleted if new ones are uploaded.

#### **FSD-02: Application Status Tracking (`public/track.php`)**
* **Description:** Students enter their **NISN** or **Application Code** (`AID-2026-XXXX`) via a `GET` search form.
* **Output:** Displays a status card containing Student Name, Grade/Class, Submission Timestamp, System Recommendation, Current Workflow Status, and Assessor Notes (if any).

---

### 3.2 Automated Preliminary Assessment Engine (`includes/functions.php`)

#### **FSD-03: `calculateEligibilityScore(array $data): array` Function**
* **Description:** A pure PHP function invoked both during `POST` application submission and inside `database/seed.php` to guarantee 100% consistent scoring across live and seeded data.
* **Weighted Scoring Rules (Maximum = 100 Points):**

| Criterion | Condition / Value Range | Points |
| :--- | :--- | :---: |
| **1. Monthly Parental Income** | `< IDR 1,500,000` | 50 |
| | `IDR 1,500,000 – IDR 3,000,000` | 30 |
| | `> IDR 3,000,000` | 10 |
| **2. Household Dependents** | `≥ 4 dependents` | 25 |
| | `2 – 3 dependents` | 15 |
| | `1 dependent` | 5 |
| **3. SKTM Availability** | `has_sktm == 1` (with uploaded file) | 15 |
| | `has_sktm == 0` | 0 |
| **4. Housing Ownership Status** | `KONTRAK` (Rented / Living with Relatives) | 10 |
| | `MILIK_SEDERHANA` (Self-Owned Simple House) | 5 |
| | `MILIK_LAYAK` (Self-Owned Standard/Luxury House) | 0 |

* **Function Output:**
  * Returns an associative array: `['score' => int, 'recommendation' => string, 'breakdown' => array]`.
  * If `score >= 70` $\rightarrow$ `'Recommended for Home Survey'`.
  * If `score < 70` $\rightarrow$ `'Not Recommended'`.

---

### 3.3 Assessor / School Admin Module (Protected Pages via `$_SESSION`)

#### **FSD-04: Assessor Authentication (`public/login.php` & `includes/auth_check.php`)**
* Uses `password_verify()` against credentials stored in the SQLite `users` table and sets `$_SESSION['assessor_id']`.
* All protected admin pages (`dashboard.php`, `detail.php`, `view_doc.php`) must include `require_once '../includes/auth_check.php';` at the top of the script.

#### **FSD-05: Dashboard & Applicant Table (`public/dashboard.php`)**
* **Summary Metrics (SQLite `COUNT` Queries):**
  * Total Applications Received
  * Recommended for Home Survey (`total_score >= 70`)
  * Scheduled for Home Survey (`current_status = 'APPROVED_FOR_SURVEY'`)
  * Final Aid Approved (`current_status = 'AID_APPROVED'`)
* **Data Table & Filtering (`GET` Query Parameters):**
  * Default query sorting: `ORDER BY total_score DESC, created_at ASC`.
  * Supports URL query filters: `?search=<name_or_nisn>&rec=<recommendation>&status=<workflow_status>&page=<page_number>`.
  * Server-side pagination via SQLite `LIMIT 25 OFFSET :offset` to ensure instant rendering with 1,000+ records.

#### **FSD-06: Application Details & Secure Document Viewer (`public/detail.php` & `public/view_doc.php`)**
* **Score Breakdown:** Displays an itemized table showing exact points earned per criterion so the assessor understands how the automated score was derived.
* **Secure Document Access (`view_doc.php?id=<app_id>&type=sktm`):**
  * Verifies an active assessor `$_SESSION` before serving any file.
  * Sends appropriate `Content-Type` headers (`application/pdf`, `image/jpeg`, `image/png`) and outputs the file via `readfile()` for inline browser viewing.
* **Assessor Decision Form (`POST`):**
  * Workflow status dropdown options:
    1. `PENDING_REVIEW` (Pending Document Review)
    2. `APPROVED_FOR_SURVEY` (Approved for Home Survey)
    3. `AID_APPROVED` (Post-Survey: Aid Approved)
    4. `AID_REJECTED` (Rejected)
  * `assessor_notes` textarea to record document verification findings or field survey remarks.

---

## 4. SQLite Database Schema (`database/scholarship.sqlite`)

```sql
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    full_name TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS applications (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    application_code TEXT NOT NULL UNIQUE,
    nisn TEXT NOT NULL UNIQUE,
    full_name TEXT NOT NULL,
    grade_class TEXT NOT NULL,
    phone_number TEXT NOT NULL,
    parent_income INTEGER NOT NULL,
    dependents_count INTEGER NOT NULL,
    housing_status TEXT NOT NULL,
    has_sktm INTEGER NOT NULL DEFAULT 0,
    sktm_file_path TEXT,
    supporting_file_path TEXT,
    total_score INTEGER NOT NULL,
    system_recommendation TEXT NOT NULL,
    current_status TEXT NOT NULL DEFAULT 'PENDING_REVIEW',
    assessor_notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_applications_score ON applications(total_score DESC);
CREATE INDEX IF NOT EXISTS idx_applications_status ON applications(current_status);
CREATE INDEX IF NOT EXISTS idx_applications_nisn ON applications(nisn);
```

---

## 5. Security & Error Handling (Native PHP Best Practices)

1. **SQL Injection Prevention:** All SQLite queries must utilize PDO Prepared Statements (`$pdo->prepare()` and `$stmt->execute()`).
2. **XSS (Cross-Site Scripting) Prevention:** All user-generated output rendered in HTML must be escaped using a helper function `e($string)` wrapping `htmlspecialchars($string, ENT_QUOTES, 'UTF-8')`.
3. **File Upload Security:**
   * Uploaded documents are stored outside the web root (`uploads/documents/` rather than `public/`), preventing direct URL execution of malicious files.
   * File type validation inspects actual file headers using `mime_content_type()` rather than relying solely on filename extensions.
4. **Zero-Config Auto-Initialization & Seeding:** When `config/database.php` is loaded for the first time and `scholarship.sqlite` does not exist, the application automatically creates the schema and executes `database/seed.php` to populate 1 default assessor account (`admin` / `admin123`) and 100 realistic dummy student applications linked to `uploads/sample_sktm.pdf`.

---

## 6. NISN Duplicate Handling Rules (New in v2.1)

| Scenario | Action |
| :--- | :--- |
| NISN not found in DB | Normal INSERT with new application_code, score, recommendation, status = PENDING_REVIEW |
| NISN found, status = `AID_REJECTED` | UPDATE existing row: new data, recalculated score, new files, status = PENDING_REVIEW, clear assessor_notes, keep same application_code |
| NISN found, status ≠ `AID_REJECTED` | Show error: "Please contact assessor if you want to update your request information" - NO data saved |

(End of file - total 290 lines)
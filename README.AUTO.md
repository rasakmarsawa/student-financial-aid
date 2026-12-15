# Automated Student Financial Aid Application & Preliminary Assessment System

A web-based application for managing student financial aid applications with automated preliminary assessment, built with native PHP, HTML/CSS/Vanilla JS, and SQLite.

## Features

### Student Module
- **Application Form** (`index.php`) - Multi-field form with client-side and server-side validation
- **Status Tracking** (`track.php`) - Check application status using NISN or Application Code

### Assessor Module (Protected)
- **Login** (`login.php`) - Session-based authentication
- **Dashboard** (`dashboard.php`) - Metrics, searchable/filterable applicant table with pagination
- **Application Details** (`detail.php`) - Score breakdown, document viewer, decision form
- **Secure Document Viewer** (`view_doc.php`) - Authenticated file access

### Automated Assessment Engine
- **Scoring Algorithm** - Weighted criteria (Income, Dependents, SKTM, Housing)
- **Recommendation Logic** - Score >= 70 = "Recommended for Home Survey", < 70 = "Not Recommended"

## Technology Stack

- **Backend**: PHP 8.x (Native, no framework)
- **Frontend**: HTML5, CSS3, Vanilla JavaScript (ES6+)
- **Styling**: Tailwind CSS via CDN
- **Database**: SQLite 3 (file-based, zero-config)
- **Web Server**: PHP Built-in Server

## Quick Start

### Prerequisites
- PHP 8.0+ with `pdo_sqlite` extension enabled

### Installation

1. Clone or navigate to the project directory:
   ```bash
   cd student-financial-aid
   ```

2. Start the PHP built-in web server:
   ```bash
   php -S localhost:8000 -t public
   ```

3. Open your browser to `http://localhost:8000`

### Default Credentials
- **Assessor Login**: `admin` / `admin123`

## Project Structure

```
student-financial-aid/
├── config/
│   └── database.php          # PDO SQLite connection & auto-initialization
├── database/
│   ├── scholarship.sqlite    # SQLite database (auto-generated)
│   └── seed.php              # Dummy data generator (100 students + 1 assessor)
├── includes/
│   ├── functions.php         # Helpers, formatting, scoring engine
│   └── auth_check.php        # Session authentication middleware
├── uploads/
│   ├── sample_sktm.pdf       # Sample document for seeded records
│   └── documents/            # Student-uploaded documents (outside web root)
├── public/                   # Web document root
│   ├── index.php             # Student application form
│   ├── track.php             # Application status tracking
│   ├── login.php             # Assessor login
│   ├── logout.php            # Session termination
│   ├── dashboard.php         # Assessor dashboard
│   ├── detail.php            # Application details & decision
│   ├── view_doc.php          # Secure document viewer
│   └── assets/
│       ├── style.css         # Custom styles (Tailwind + custom)
│       └── app.js            # Form validation, UI interactions
└── README.md
```

## Database Schema

### `users` table
- `id` - Primary key
- `username` - Unique username
- `password_hash` - bcrypt hashed password
- `full_name` - Assessor name
- `created_at` - Timestamp

### `applications` table
- `id` - Primary key
- `application_code` - Unique code (format: AID-YYYY-XXXX)
- `nisn` - Student NISN (10 digits, unique)
- `full_name` - Student name
- `grade_class` - Grade/Class (e.g., X-A, XI-IPA-1)
- `phone_number` - Phone (10-14 digits)
- `parent_income` - Monthly income in IDR
- `dependents_count` - Number of dependents
- `housing_status` - KONTRAK / MILIK_SEDERHANA / MILIK_LAYAK
- `has_sktm` - Boolean (0/1)
- `sktm_file_path` - Uploaded SKTM filename
- `supporting_file_path` - Supporting document filename
- `total_score` - Calculated score (0-100)
- `system_recommendation` - "Recommended for Home Survey" / "Not Recommended"
- `current_status` - Workflow status
- `assessor_notes` - Assessor remarks
- `created_at` / `updated_at` - Timestamps

## Scoring Rules

| Criterion | Condition | Points |
|-----------|-----------|--------|
| **Monthly Parental Income** | < 1,500,000 IDR | 50 |
| | 1,500,000 - 3,000,000 IDR | 30 |
| | > 3,000,000 IDR | 10 |
| **Household Dependents** | >= 4 | 25 |
| | 2 - 3 | 15 |
| | 1 | 5 |
| **SKTM Availability** | Yes (with document) | 15 |
| | No | 0 |
| **Housing Status** | KONTRAK (Rented) | 10 |
| | MILIK_SEDERHANA (Simple) | 5 |
| | MILIK_LAYAK (Standard/Luxury) | 0 |

**Maximum Score**: 100
- **>= 70**: Recommended for Home Survey
- **< 70**: Not Recommended

## Workflow

```
Student Application
        │
        ▼
Validation (JS + PHP)
        │
        ▼
File Upload → /uploads/documents/
        │
        ▼
Scoring Engine Calculation
        │
        ├─ Score >= 70 ──→ "Recommended for Home Survey"
        └─ Score < 70 ───→ "Not Recommended"
        │
        ▼
Insert into SQLite
        │
        ▼
Assessor Login → Dashboard
        │
        ▼
View Details → Verify Documents
        │
        ▼
Update Status:
  • PENDING_REVIEW
  • APPROVED_FOR_SURVEY
  • AID_APPROVED
  • AID_REJECTED
```

## Security Features

- **SQL Injection Prevention** - PDO Prepared Statements
- **XSS Prevention** - `htmlspecialchars()` wrapper function `e()`
- **File Upload Security** - MIME type validation via `finfo`, storage outside web root
- **Authentication** - Session-based with `password_verify()`
- **Authorization** - Protected routes require active assessor session

## API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET/POST | `/index.php` | Student application form |
| GET | `/track.php?search=` | Track application status |
| GET/POST | `/login.php` | Assessor authentication |
| GET | `/logout.php` | End session |
| GET | `/dashboard.php` | Assessor dashboard |
| GET | `/detail.php?id=` | Application details |
| POST | `/detail.php?id=` | Update application status |
| GET | `/view_doc.php?id=&type=` | Secure document access |

## Development

### Seeding Database
The database auto-initializes on first run. To manually re-seed:
```bash
php database/seed.php
```

### File Permissions
Ensure `uploads/documents/` is writable:
```bash
chmod 755 uploads/documents
```

## License

This project is for educational/demonstration purposes.
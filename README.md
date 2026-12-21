# IUB & E Web Portal

A department-level academic management portal for students, teachers, and administrators at **The Islamia University of Bahawalpur (IUB)** — Faculty of Computing, Department of Information Technology.

> **Final Year Project** · Author: Masood Ul Rehman (S23BINFT1M01101) · Supervisor: Dr. Rizwan Ali Shah

The portal brings course enrollments, teacher-entered attendance and marks, automatic totals/grades/CGPA, attendance eligibility, course resources, and announcements together in one role-based workflow for departmental use. It is a prototype that runs locally on XAMPP and does not replace the university's official central portal.

![Landing page](docs/screenshots/landing.png)

## Features

### Student
- Dashboard with enrolled courses and announcements
- Course resources and course detail pages
- Date-wise attendance records, percentage, and 75% eligibility status
- Semester results with letter grades and credit-hour weighted CGPA
- Profile management

### Teacher
- Dashboard and assigned courses with student rosters
- Batch attendance marking (mark all present/absent)
- Marks entry — midterm (30) + final (50) + assignment (20) — with automatic total and grade calculation
- Course resource uploads and announcements

### Administrator
- Dashboard statistics and pending-registration approval queue
- User management and direct student/teacher account creation
- Departments, programmes, course catalog with teacher assignment
- Enrollments, marks locking, and system activity/audit log

### Security
- Bcrypt password hashing (`password_hash` / `password_verify`)
- PDO prepared statements for all database access
- CSRF tokens on all forms
- Role-based access control and admin approval before first login
- Audit logging of important actions

## Tech Stack

| Layer | Technology |
|-------|------------|
| Backend | PHP 8 (MVC-style, no framework), PDO |
| Database | MariaDB / MySQL |
| Frontend | HTML, CSS, JavaScript, Bootstrap 5 |
| Server | Apache via XAMPP |

## Screenshots

| Login | Admin dashboard |
|-------|-----------------|
| ![Login](docs/screenshots/login.png) | ![Admin dashboard](docs/screenshots/admin-dashboard.png) |

| Teacher dashboard | Student dashboard |
|-------------------|-------------------|
| ![Teacher dashboard](docs/screenshots/teacher-dashboard.png) | ![Student dashboard](docs/screenshots/student-dashboard.png) |

## Setup (XAMPP, Windows)

1. Install [XAMPP](https://www.apachefriends.org/) (PHP 8.x + MariaDB/MySQL).
2. Copy this project folder into XAMPP's web root as `C:\xampp\htdocs\iub-portal-php\` (so `index.php` sits directly inside it). If you cloned this repository under a different folder name, either rename it to `iub-portal-php` or adjust the URL in step 6 accordingly.
3. Open the XAMPP Control Panel and **Start** both **Apache** and **MySQL**.
4. Import the database: open <http://localhost/phpmyadmin/>, go to **Import**, choose `database.sql` from the project folder, and click **Go**. This creates the `iub_web_portal` database, all tables, and demo seed data.
   > ⚠️ Re-importing `database.sql` drops and recreates all portal tables, wiping data entered since the last import.
5. Check `config/config.php` — it already matches a default XAMPP install (host `localhost`, database `iub_web_portal`, user `root`, empty password). Edit it only if your MySQL credentials differ; values can also be overridden with `DB_HOST` / `DB_NAME` / `DB_USER` / `DB_PASS` environment variables. Never commit real credentials.
6. Open <http://localhost/iub-portal-php/> and log in with a demo account below.
7. Uploaded profile photos and course files are stored under `public/uploads/` — make sure Apache can write to that folder.

No Composer install or build step is needed. Bootstrap 5 and Bootstrap Icons load from CDN, so an internet connection is required for styling.

## Demo Accounts

Seeded by `database.sql` for evaluation and demonstration only — change these passwords before any real deployment.

| Role | Name | Email | Password |
|------|------|-------|----------|
| Administrator | Central System Administrator | `admin@iub.edu.pk` | `Admin@12345` |
| Teacher | Dr. Rizwan Ali Shah | `dr.rizwan@iub.edu.pk` | `Teacher@12345` |
| Teacher | Dr. Asif Mehmood | `dr.asif@iub.edu.pk` | `Teacher@12345` |
| Student | Masood Ul Rehman | `masood@iub.edu.pk` | `Student@12345` |
| Student | Ayesha Khan | `ayesha@iub.edu.pk` | `Student@12345` |
| Student (pending approval) | Muhammad Usman | `usman@iub.edu.pk` | `Student@12345` |

The pending student demonstrates the approval workflow: log in as admin, open **Pending Approvals**, and approve the account before it can sign in.

Seed data also includes 3 departments, 2 programmes, 4 courses, enrollments, attendance, marks/grades, course resources, and announcements.

## Grading Scale

Total = Midterm (max 30) + Final (max 50) + Assignment (max 20)

| Grade | Total | Grade point |
|-------|-------|-------------|
| A | 80–100 | 4.00 |
| B | 70–79.99 | 3.00 |
| C | 60–69.99 | 2.00 |
| D | 50–59.99 | 1.00 |
| F | below 50 | 0.00 |

CGPA = Σ (credit hours × grade point) ÷ Σ credit hours. Attendance % = sessions present ÷ total sessions × 100.

## Project Structure

```
iub-portal-php/
├── index.php               # Front controller: index.php?page=<name>
├── config/config.php       # Database settings (XAMPP defaults, env overrides)
├── database.sql            # Schema + seed data (import in phpMyAdmin)
├── docs/screenshots/       # Interface screenshots
├── app/
│   ├── controllers/        # One controller per page (student_*, teacher_*, admin_*, auth)
│   ├── models/             # db.php (PDO) + helpers.php (auth/CSRF/grade/CGPA logic)
│   └── views/layout.php    # Shared layout: top bar + role sidebar
└── public/
    ├── assets/css|js       # Custom CSS and JavaScript
    └── uploads/            # Uploaded profile photos / course files (git-ignored)
```

## Troubleshooting

- **PDO "could not find driver":** enable `extension=pdo_mysql` in `C:\xampp\php\php.ini` and restart Apache.
- **Access denied for user 'root':** your MySQL root password is not empty — update `config/config.php` (or set `DB_PASS`).
- **Unknown database 'iub_web_portal':** `database.sql` has not been imported yet, or MySQL was not running during import.
- **Page loads unstyled:** Bootstrap loads from a CDN — check your internet connection and confirm the folder name under `htdocs` matches the URL.
- **Apache/MySQL will not start:** another program is using port 80/3306 — change the ports in the XAMPP Control Panel config.

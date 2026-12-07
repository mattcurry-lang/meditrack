# MediTrack - Patient Health Record System (PHP + MySQL + CSS)

## Features
- Patient registration with validation (unique email, strong password, hashed with `password_hash`)
- Secure login/logout (prepared statements, session ID regeneration, CSRF tokens, 5-attempt lockout, 30-min inactivity timeout)
- Dashboard with summary stats and recent records
- Health records: add, view, edit, delete, search, print
- Profile editing and password change

## Setup (XAMPP / WAMP / Laragon)
1. Copy the `patient-health-system` folder into `htdocs` (XAMPP) or `www` (WAMP).
2. Start **Apache** and **MySQL**.
3. Open phpMyAdmin -> **Import** -> choose `database.sql` -> Go.
   (This creates the database `patient_health_db` and both tables.)
4. If your MySQL user/password is not `root` / empty, edit `config.php`.
5. Visit http://localhost/patient-health-system/ and register an account.

## Requirements
PHP 7.4+ (works on PHP 8.x), MySQL 5.7+ / MariaDB 10.3+, PDO MySQL extension (enabled by default).

## Files
| File | Purpose |
|---|---|
| database.sql | Database + tables |
| config.php | DB connection and session start |
| includes/functions.php | Helpers: escaping, CSRF, auth, validation |
| includes/header.php, footer.php | Shared layout |
| index.php | Landing page |
| register.php, login.php, logout.php | Authentication |
| dashboard.php | Summary page |
| records.php, record_form.php, record_view.php, record_delete.php | Health record CRUD |
| profile.php | Edit profile / change password |
| css/style.css | Styling |

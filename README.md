# QSU Admissions and Registrar Portal

A Laravel 12 and MySQL application for student registration, admission processing, registrar enrollment tracking, and president read-only oversight.

## 1. Requirements

- PHP 8.2 or newer with PDO MySQL, OpenSSL, Mbstring, Fileinfo and XML enabled
- Composer 2
- MySQL 8 (or compatible MySQL server)
- XAMPP is suitable for local development

## 2. Configure MySQL

1. Start Apache and MySQL in the XAMPP Control Panel.
2. Open phpMyAdmin and create a database named `finalsystem` using `utf8mb4` collation.
3. In `.env`, set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` for the local MySQL account. The defaults use `127.0.0.1:3306`, database `finalsystem`, and user `root` with no password.

## 3. Install and initialize

From this project directory, run:

```sh
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Open `http://127.0.0.1:8000`. For Apache, point the virtual host/document root to this project's `public` directory. Never expose the project root as the web root.

## Railway production deployment

Railway's Railpack PHP provider reads `ext-pdo_mysql` from `composer.json`. The `railpack.json` start command explicitly invokes `bash start-container.sh`; the script clears build-time caches, checks the runtime PDO drivers and resolved DB target, then runs only `php artisan migrate --force` before rebuilding caches. It never seeds or resets the database. Set the web service variable `RAILPACK_PHP_EXTENSIONS=pdo_mysql` so Railpack includes the driver in the built PHP runtime.

Configure either the Railway MySQL service variables `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, and `MYSQLPASSWORD`, or the equivalent `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`. Do not put credentials in source control. Keep `APP_ENV=production` and `APP_KEY` set in Railway.

The seed command creates these staff accounts (all use the requested initial password `admin`):

- `Admission@gmail.com` — Admission module
- `Registrar@gmail.com` — Registrar module
- `President@gmail.com` — president read-only overview

Change these demo passwords before using the application beyond local demonstration. Student accounts are self-registered.

## 4. Student process

1. Register with name, email, password, and acceptance of the privacy statement.
2. Complete the admission form with contact, personal, family, education and program details; upload a profile photo if available.
3. Complete and submit the F2 Personal Data Form. The system stores its submission timestamp.
4. Upload a Birth Certificate and a PSA document. PDF/JPG/PNG are accepted up to 5 MB per document; profile photos are JPG/PNG up to 2 MB. Files are stored on the private local disk and delivered only through an authorized download route.
5. Admission staff verifies or rejects each upload with a reason. Students can upload a corrected copy and receive an in-portal notice with the review decision.
6. Request a QSU-CAT permit. Admission staff approves it with date, time and room, or rejects it with a reason. Approved permits can be printed or saved as PDF from the browser, and permit decisions generate in-portal student notices.
7. Take the scheduled examination. Staff records completion and enters score, rating, and recommendation. Rankings recalculate from all recorded scores.
8. Admission staff records the final qualification/admission decision, which generates an in-portal student notice. Registrar staff tracks Not started, In progress, Ready, and Enrolled states and can record a block/section.

## 5. Staff dashboards and reporting

- **Admission:** applicant forms, requirement review, permit scheduling, exam completion, results/rankings, and admission decisions.
- **Registrar:** applicant programs, QSU-CAT results, requirement statuses, qualification and enrollment tracking, block/section, DSS summary indicators, follow-up alerts, and CSV export.
- **President:** read-only dashboard across admission and registrar records, summaries, and recent administrative activity.

Every staff mutation is written to the activity log. Access to admission, registrar and president actions is role-checked server-side. The current export is CSV for admission records; no external SIS integration is configured, so enrollment transfer requires a later institution-specific integration.

## 6. Database and uploaded files

The migrations create the users, applicants, requirements, exam permits, activity logs, and student notice tables. Uploaded files use Laravel's private local storage and are not made available through a public symlink. Back up the MySQL database and `storage/app/private` together.


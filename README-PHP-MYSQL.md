# PHP + MySQL migration branch

This branch is a separate migration workspace. The original MongoDB/Express implementation remains unchanged on the default branch.

## Local setup (Windows / XAMPP)
1. Install XAMPP with Apache, MySQL, and PHP.
2. Clone or download this branch into C:/xampp/htdocs/softdevrepoo.
3. Start Apache and MySQL in the XAMPP Control Panel.
4. Open localhost/phpmyadmin, choose Import, and import database/schema.sql.
5. Open localhost/softdevrepoo/setup/seed.php once to create demo accounts and starter data.
6. Delete setup/seed.php after the seed completes successfully.
7. Open localhost/softdevrepoo/. The PHP entry point redirects to the existing public sign-in page.

Demo password: pass123. Demo accounts: admin@sccvalenzuela.edu.ph, adviser@sccvalenzuela.edu.ph, reyes@sccvalenzuela.edu.ph, juan@sccvalenzuela.edu.ph, and parent@sccvalenzuela.edu.ph.

## Current migration status
This is an IN-PROGRESS migration foundation, not a complete feature-equivalent replacement. It includes a relational MySQL schema, PDO connection, PHP session login/logout, and initial read endpoints for grades, schedules, announcements, notifications, document requests, config, and options. The remaining endpoints and business workflows still need implementation and testing: grade Excel upload/review/finalization, report cards and demo email records, student registration and document tracking, complete admin CRUD, timetable creation and substitute assignment, dashboard stats parity, and frontend asset compatibility (including the ExcelJS browser library).

The PHP API currently returns HTTP 501 for endpoints that have not yet been migrated. Do not use this branch for a final class demonstration until all required endpoints are implemented and tested in XAMPP. Do not delete the original MongoDB branch. Do not import a MongoDB dump directly into MySQL; map and migrate records after the SQL schema is finalized.

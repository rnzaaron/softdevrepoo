# PHP + MySQL migration branch

This branch is a separate migration workspace. The original MongoDB/Express implementation remains unchanged on the default branch.

## Local setup (Windows / XAMPP)
1. Install XAMPP with Apache, MySQL, and PHP.
2. Copy the repository folder into C:/xampp/htdocs/softdevrepoo.
3. Start Apache and MySQL in XAMPP.
4. Open localhost/phpmyadmin, choose Import, and import database/schema.sql.
5. Open localhost/softdevrepoo/.

## Migration status
The schema and first PHP API foundation are in place, but this is NOT yet a complete feature-equivalent replacement. Remaining work includes demo account seeding, grade upload/review/finalization, student registration and document tracking, admin CRUD, schedules and substitute assignment, reports/email records, complete endpoint compatibility, and local testing. Do not use this branch for final demonstration until those are completed.

-- Lab 4 database bootstrap.
-- Run once as a MySQL administrator account, for example:
--   mysql -u root -h 127.0.0.1 -P 3307 < database/lab4-setup.sql
--
-- The application user is scoped to these two schemas. It gets DDL rights only
-- because `php artisan migrate` runs as the same account in this course setup.
-- campus_events_test is used by phpunit.xml so a test run never touches
-- the development data.

CREATE DATABASE IF NOT EXISTS `campus_events`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

CREATE DATABASE IF NOT EXISTS `campus_events_test`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

-- MySQL resolves 127.0.0.1 back to "localhost", so both spellings are created.
CREATE USER IF NOT EXISTS 'campus_app'@'localhost' IDENTIFIED BY 'Lab4Pass2026';
CREATE USER IF NOT EXISTS 'campus_app'@'127.0.0.1' IDENTIFIED BY 'Lab4Pass2026';

GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES
    ON `campus_events`.* TO 'campus_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES
    ON `campus_events_test`.* TO 'campus_app'@'localhost';

GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES
    ON `campus_events`.* TO 'campus_app'@'127.0.0.1';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES
    ON `campus_events_test`.* TO 'campus_app'@'127.0.0.1';

FLUSH PRIVILEGES;

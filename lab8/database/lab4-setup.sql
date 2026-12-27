-- Lab 4+ database bootstrap (development / lab instance).
-- Run once as a MySQL administrator account, for example:
--   mysql -u root -h 127.0.0.1 -P 3307 < database/lab4-setup.sql
--
-- IMPORTANT (Lab 8): replace CHANGE_ME_STRONG_PASSWORD below with a strong,
-- unique password and use the same value for DB_PASSWORD in your local .env.
-- Never commit the .env file. The password is deliberately NOT hard-coded here.
--
-- The application user is scoped to these two schemas. It gets DDL rights only
-- because `php artisan migrate` runs as the same account in this course setup.
-- For production, use separate migration and runtime accounts:
-- see deployment-checklist.md (least-privilege MySQL account).

CREATE DATABASE IF NOT EXISTS `campus_events`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

CREATE DATABASE IF NOT EXISTS `campus_events_test`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

-- MySQL resolves 127.0.0.1 back to "localhost", so both spellings are created.
CREATE USER IF NOT EXISTS 'campus_app'@'localhost' IDENTIFIED BY 'CHANGE_ME_STRONG_PASSWORD';
CREATE USER IF NOT EXISTS 'campus_app'@'127.0.0.1' IDENTIFIED BY 'CHANGE_ME_STRONG_PASSWORD';

GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES
    ON `campus_events`.* TO 'campus_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES
    ON `campus_events_test`.* TO 'campus_app'@'localhost';

GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES
    ON `campus_events`.* TO 'campus_app'@'127.0.0.1';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES
    ON `campus_events_test`.* TO 'campus_app'@'127.0.0.1';

FLUSH PRIVILEGES;

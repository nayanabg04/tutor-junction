<?php
/**
 * config.php — Database credentials
 * ─────────────────────────────────
 * HOW TO SET UP ON HOSTINGER (2 minutes):
 *
 * 1. Log into hPanel → Databases → MySQL Databases
 * 2. Create a new database (e.g. u123456_tutorjxn)
 * 3. Create a database user and assign it to the database
 * 4. Fill in the values below and save
 * 5. Upload to Hostinger — done! Table is created automatically.
 *
 * phpMyAdmin (visual database viewer):
 *   hPanel → Databases → phpMyAdmin → select your database
 *   → You'll see the "registrations" table with all entries!
 */

define('DB_HOST', 'localhost');
define('DB_NAME', '');          // ← your database name   e.g. u123456_tutorjxn
define('DB_USER', '');          // ← your database user   e.g. u123456_admin
define('DB_PASS', '');          // ← your database password

// Admin panel password
define('ADMIN_PASSWORD', 'TutorJxn@2026');   // ← change to something strong!

<?php
/**
 * db.php — PDO connection + auto table setup
 * Auto-creates the registrations table on first run.
 */

require_once __DIR__ . '/config.php';

function getDB(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;

    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER, DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
        createTableIfNeeded($pdo);
    } catch (PDOException $e) {
        error_log('DB connection failed: ' . $e->getMessage());
        throw $e;
    }

    return $pdo;
}

function createTableIfNeeded(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS registrations (
            id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            full_name   VARCHAR(150)  NOT NULL,
            email       VARCHAR(255)  NOT NULL,
            phone       VARCHAR(20)   NOT NULL,
            year_group  VARCHAR(60)   NOT NULL,
            subjects    VARCHAR(100)  NOT NULL,
            message     TEXT,
            notes       TEXT,
            status      ENUM('New','Contacted','Enrolled','Closed') NOT NULL DEFAULT 'New',
            created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_status     (status),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    // Add notes + updated_at if upgrading from older schema
    try { $pdo->exec("ALTER TABLE registrations ADD COLUMN notes TEXT AFTER message"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE registrations ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at"); } catch (Exception $e) {}
}

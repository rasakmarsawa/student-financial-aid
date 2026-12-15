<?php

declare(strict_types=1);

function getDatabase(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $dbPath = __DIR__ . '/../database/scholarship.sqlite';
    $dbDir = dirname($dbPath);

    if (!is_dir($dbDir)) {
        mkdir($dbDir, 0755, true);
    }

    $dsn = 'sqlite:' . $dbPath;
    $pdo = new PDO($dsn);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

    initializeSchema($pdo);

    if (!file_exists($dbPath) || filesize($dbPath) < 1000) {
        require_once __DIR__ . '/../database/seed.php';
        seedDatabase($pdo);
    }

    return $pdo;
}

function initializeSchema(PDO $pdo): void
{
    $pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    full_name TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS applications (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    application_code TEXT NOT NULL UNIQUE,
    nisn TEXT NOT NULL UNIQUE,
    full_name TEXT NOT NULL,
    grade_class TEXT NOT NULL,
    phone_number TEXT NOT NULL,
    parent_income INTEGER NOT NULL,
    dependents_count INTEGER NOT NULL,
    housing_status TEXT NOT NULL,
    has_sktm INTEGER NOT NULL DEFAULT 0,
    sktm_file_path TEXT,
    supporting_file_path TEXT,
    total_score INTEGER NOT NULL,
    system_recommendation TEXT NOT NULL,
    current_status TEXT NOT NULL DEFAULT 'PENDING_REVIEW',
    assessor_notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_applications_score ON applications(total_score DESC);
CREATE INDEX IF NOT EXISTS idx_applications_status ON applications(current_status);
CREATE INDEX IF NOT EXISTS idx_applications_nisn ON applications(nisn);
SQL
    );
}
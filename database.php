<?php

class Database {
    private $pdo;

    public function __construct() {
        $dbPath = defined('DB_PATH') ? DB_PATH : (__DIR__ . '/boatsafe.db');
        // If DB_PATH is a relative path, resolve it relative to this file
        if ($dbPath && $dbPath[0] !== '/') {
            $dbPath = __DIR__ . '/' . $dbPath;
        }
        try {
            $this->pdo = new PDO("sqlite:" . $dbPath);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->exec("PRAGMA foreign_keys = ON");
            $this->pdo->exec("PRAGMA journal_mode = WAL");
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            die("A system error occurred. Please try again later.");
        }
    }

    public function getConnection() {
        return $this->pdo;
    }

    public function createTables() {
        // Core tables
        $commands = [
            // Classes
            'CREATE TABLE IF NOT EXISTS classes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                datetime TEXT NOT NULL,
                location TEXT NOT NULL,
                capacity INTEGER NOT NULL,
                published INTEGER NOT NULL DEFAULT 0,
                description TEXT
            )',

            // Students — phone added in V2
            'CREATE TABLE IF NOT EXISTS students (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                phone TEXT
            )',

            // Registrations — experience_level + registered_at added in V2
            'CREATE TABLE IF NOT EXISTS registrations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                class_id INTEGER NOT NULL,
                student_id INTEGER NOT NULL,
                status TEXT NOT NULL DEFAULT \'registered\',
                notes TEXT,
                experience_level TEXT,
                registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (class_id) REFERENCES classes(id),
                FOREIGN KEY (student_id) REFERENCES students(id)
            )',

            // Waitlist signups (V2 new)
            'CREATE TABLE IF NOT EXISTS waitlist_signups (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT NOT NULL UNIQUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                notified_at TIMESTAMP NULL
            )',

            // Contact form submissions (V2 new)
            'CREATE TABLE IF NOT EXISTS contact_submissions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL,
                phone TEXT,
                subject TEXT NOT NULL,
                message TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                read_at TIMESTAMP NULL
            )',
        ];

        foreach ($commands as $command) {
            $this->pdo->exec($command);
        }

        // Migration: add new columns to existing tables safely
        $migrations = [
            "ALTER TABLE students ADD COLUMN phone TEXT",
            "ALTER TABLE registrations ADD COLUMN experience_level TEXT",
            "ALTER TABLE registrations ADD COLUMN registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP",
            "ALTER TABLE classes ADD COLUMN description TEXT",
        ];

        foreach ($migrations as $migration) {
            try {
                $this->pdo->exec($migration);
            } catch (PDOException $e) {
                // Column already exists — ignore "duplicate column" errors
                if (strpos($e->getMessage(), 'duplicate column') === false &&
                    strpos($e->getMessage(), 'already exists') === false) {
                    error_log("Migration warning: " . $e->getMessage());
                }
            }
        }
    }
}

// Create the database and tables
$db = new Database();
$db->createTables();

<?php
// Database settings - change these to match your MySQL setup.
// Default XAMPP/WAMP: user "root" with an empty password.
define('DB_HOST', 'localhost');
define('DB_NAME', 'patient_health_db');
define('DB_USER', 'root');
define('DB_PASS', '');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function db()
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                array(
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                )
            );
        } catch (PDOException $ex) {
            die('Database connection failed. Check the settings in config.php and make sure you imported database.sql.');
        }
    }
    return $pdo;
}

<?php
// Configuration file with sensitive keys
// IMPORTANT: Update OPENAI_API_KEY with your actual key

define('OPENAI_API_KEY', 'YOUR_OPENAI_API_KEY_HERE');
define('DB_HOST', 'localhost');
define('DB_NAME', 'u970984668_autopost');
define('DB_USER', 'u970984668_autopost');
define('DB_PASS', 'YOUR_DB_PASSWORD_HERE');
define('DB_CHARSET', 'utf8mb4');
define('SITE_URL', 'https://yohire.in');

function get_db_connection()
{
    try {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
        return new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } catch (PDOException $e) {
        die('Database connection failed: ' . $e->getMessage());
    }
}
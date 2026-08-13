<?php

// Load .env if present
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line) || str_starts_with($line, '#')) continue;
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            if (!defined($name)) {
                define($name, $value);
            }
        }
    }
}

if (!defined('APP_ID')) define('APP_ID', 'qjh');
if (!defined('APP_SECRET')) define('APP_SECRET', 'wafa1122-job-hunter-secret-2024');
if (!defined('JWT_ALG')) define('JWT_ALG', 'HS256');
if (!defined('SESSION_COOKIE')) define('SESSION_COOKIE', 'qjh_sid');
if (!defined('SESSION_MAX_AGE')) define('SESSION_MAX_AGE', 365 * 24 * 60 * 60);

if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_PORT')) define('DB_PORT', '3306');
if (!defined('DB_NAME')) define('DB_NAME', 'ittefaq_job');
if (!defined('DB_USER')) define('DB_USER', 'ittefaq_job');
if (!defined('DB_PASS')) define('DB_PASS', 'Wafa@4052364');

if (!defined('JOOBLE_API_KEY')) define('JOOBLE_API_KEY', '11e7aff0-950f-49c0-8ad1-3f8f48e22e6c');
if (!defined('JOOBLE_MONTHLY_LIMIT')) define('JOOBLE_MONTHLY_LIMIT', 500);
if (!defined('CRON_SECRET_KEY')) define('CRON_SECRET_KEY', 'jooble_cron_secret_2026_qjh');

if (!defined('SMTP_HOST')) define('SMTP_HOST', 'mail.qureshijobhunter.online');
if (!defined('SMTP_PORT')) define('SMTP_PORT', 465);
if (!defined('SMTP_USER')) define('SMTP_USER', 'account@qureshijobhunter.online');
if (!defined('SMTP_PASS')) define('SMTP_PASS', 'Wafa@4052364');
if (!defined('SMTP_FROM_EMAIL')) define('SMTP_FROM_EMAIL', 'account@qureshijobhunter.online');
if (!defined('SMTP_FROM_NAME')) define('SMTP_FROM_NAME', 'Qureshi Job Hunter');

function getDb(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

<?php
/** Configure BLOODLINK_DB_* in Apache/PHP environment for production. */
define('BLOODLINK_ENV', strtolower((string) (getenv('BLOODLINK_ENV') ?: 'development')));
$dbHost = getenv('BLOODLINK_DB_HOST');
$dbUser = getenv('BLOODLINK_DB_USER');
$dbPass = getenv('BLOODLINK_DB_PASS');
$dbName = getenv('BLOODLINK_DB_NAME');
if (BLOODLINK_ENV === 'production' && (!$dbHost || !$dbUser || $dbPass === false || $dbPass === '' || !$dbName)) {
    error_log('BloodLink production database configuration is incomplete.');
    http_response_code(503);
    exit('Service unavailable');
}
define('DB_HOST', $dbHost !== false && $dbHost !== '' ? $dbHost : '127.0.0.1');
define('DB_USER', $dbUser !== false && $dbUser !== '' ? $dbUser : 'root');
define('DB_PASS', $dbPass !== false ? $dbPass : '');
define('DB_NAME', $dbName !== false && $dbName !== '' ? $dbName : 'bloodlink');
define('BLOODLINK_FORCE_HTTPS', filter_var(getenv('BLOODLINK_FORCE_HTTPS') ?: '0', FILTER_VALIDATE_BOOLEAN));
define('APP_NAME', 'BloodLink');
define('BLOODLINK_GMAIL_ADDRESS', trim((string) (getenv('BLOODLINK_GMAIL_ADDRESS') ?: '')));
define('BLOODLINK_GMAIL_APP_PASSWORD', preg_replace('/\s+/', '', (string) (getenv('BLOODLINK_GMAIL_APP_PASSWORD') ?: '')));

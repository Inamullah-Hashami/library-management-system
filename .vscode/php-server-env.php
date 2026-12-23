<?php
// Defaults for the PHP Server extension; start-local.ps1 sets these as process environment variables.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', dirname(__DIR__).'/php-error.log');

foreach ([
    'LMS_DB_HOST' => '127.0.0.1',
    'LMS_DB_PORT' => '3307',
    'LMS_DB_NAME' => 'library_management_system',
    'LMS_DB_USER' => 'root',
    'LMS_DB_PASS' => '',
] as $name => $value) {
    if (getenv($name) === false) {
        putenv($name.'='.$value);
        $_ENV[$name] = $value;
    }
}

<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/load_env.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$appEnvironment = getenv('APP_ENV') ?: 'development';
$dbHost = getenv('DB_HOST');
$dbUser = getenv('DB_USER');
$dbPassword = getenv('DB_PASSWORD');
$dbName = getenv('DB_NAME');

if ($appEnvironment === 'development') {
    $dbHost = $dbHost === false || $dbHost === '' ? '127.0.0.1' : $dbHost;
    $dbUser = $dbUser === false || $dbUser === '' ? 'root' : $dbUser;
    $dbPassword = $dbPassword === false ? '' : $dbPassword;
    $dbName = $dbName === false || $dbName === '' ? 'pw-encuesta-satisfaccion' : $dbName;
} elseif (
    $dbHost === false || $dbHost === '' ||
    $dbUser === false || $dbUser === '' ||
    $dbPassword === false || $dbPassword === '' ||
    $dbName === false || $dbName === ''
) {
    throw new RuntimeException('Production database environment variables are not configured.');
}

$conn = new mysqli($dbHost, $dbUser, $dbPassword, $dbName);
$conn->set_charset('utf8mb4');

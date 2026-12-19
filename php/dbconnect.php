<?php

$user = getenv('GROOTCAM_DB_USER');
$password = getenv('GROOTCAM_DB_PASSWORD');

if ($user === false || $user === '' || $password === false || $password === '') {
    error_log('Grootcam database credentials are not configured.');
    http_response_code(500);
    exit('Database configuration error.');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $db = mysqli_connect('localhost', $user, $password, 'grootcam');
} catch (mysqli_sql_exception $e) {
    error_log('Grootcam database connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Database connection failed.');
}
?>
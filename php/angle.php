<?php
require_once __DIR__ . '/dbconnect.php';

header('Content-Type: application/json');

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    echo json_encode(['error' => 'Only GET and POST requests are supported.']);
    mysqli_close($db);
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestedAngle = filter_input(
        INPUT_POST,
        'value',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => -90, 'max_range' => 90]]
    );

    if ($requestedAngle === false || $requestedAngle === null) {
        http_response_code(422);
        echo json_encode(['error' => 'Enter an angle between -90 and 90 degrees.']);
        mysqli_close($db);
        exit;
    }

    $statement = mysqli_prepare(
        $db,
        'UPDATE grootcam
         SET grootcam_angle = ?, grootcam_write_date = NOW()
         WHERE grootcam_index = 1'
    );
    mysqli_stmt_bind_param($statement, 'i', $requestedAngle);
    mysqli_stmt_execute($statement);
    mysqli_stmt_close($statement);
    $message = 'Angle updated.';
}

$result = mysqli_query(
    $db,
    'SELECT grootcam_angle, grootcam_read_date
     FROM grootcam
     WHERE grootcam_index = 1'
);
$row = mysqli_fetch_assoc($result);
$angle = (int) $row['grootcam_angle'];
$readDate = $row['grootcam_read_date'];
$pollDate = DateTimeImmutable::createFromFormat(
    'Y-m-d H:i:s',
    $readDate,
    new DateTimeZone('Europe/Brussels')
);
$elapsed = $pollDate === false ? PHP_INT_MAX : time() - $pollDate->getTimestamp();

echo json_encode([
    'angle' => $angle,
    'readDate' => $readDate,
    'online' => $elapsed <= 55,
    'message' => $message,
]);

mysqli_close($db);

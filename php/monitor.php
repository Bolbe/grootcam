<?php
/*
    Monitor angle change and sends update to the camera
*/

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit;
}

require_once __DIR__ . '/dbconnect.php';

// update field with timestamp. This timestamp indicates the last time the camera polled the server.
// The turret is considered online when it is polled within the last 55 seconds.
$now = new DateTimeImmutable('now', new DateTimeZone('Europe/Brussels'));
$sql = "UPDATE grootcam SET grootcam_read_date='".$now->format("Y-m-d H:i:s")."' WHERE grootcam_index=1";
mysqli_query($db, $sql);

$loop = 0;
$angle = 0;
$read_date = "";

while (true) {
    $loop++;
    $result = mysqli_query($db,"SELECT * FROM `grootcam` WHERE `grootcam_index`=1");
    $row = $result->fetch_assoc();
    $angle = $row['grootcam_angle'];
    $read_date = $row['grootcam_read_date'];
    // if reference angle is not provided, exit the loop to give the current angle value right away.
    if (!isset($_GET['myangle']) || !is_numeric($_GET['myangle'])) break; 
    $myangle = intval($_GET['myangle']);
    if ($myangle!=$angle || $loop>25) break; // exit loop if angle changed or after 25 iterations because the time out will occur anyway (2*25=50s)
    sleep(2); // poll database every 2 seconds to check for angle change
}

http_response_code(200);
echo $angle."|".$read_date;
mysqli_close($db);
?>
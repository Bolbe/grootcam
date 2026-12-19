<?php
require_once __DIR__ . '/dbconnect.php';

$isJsonRequest = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestedAngle = filter_input(
        INPUT_POST,
        'angle',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => -90, 'max_range' => 90]]
    );

    if ($requestedAngle === false || $requestedAngle === null) {
        if ($isJsonRequest) {
            http_response_code(422);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Enter an angle between -90 and 90 degrees.']);
            mysqli_close($db);
            exit;
        }
        $message = 'Enter an angle between -90 and 90 degrees.';
        $messageType = 'error';
    } else {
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
        $messageType = 'success';
    }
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
$pollDate = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $readDate);
$elapsed = $pollDate === false ? PHP_INT_MAX : time() - $pollDate->getTimestamp();
$isOnline = $elapsed <= 55;

if ($isJsonRequest) {
    header('Content-Type: application/json');
    echo json_encode([
        'angle' => $angle,
        'readDate' => $readDate,
        'online' => $isOnline,
        'message' => $message,
    ]);
    mysqli_close($db);
    exit;
}

mysqli_close($db);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Grootcam Control</title>
    <link rel="stylesheet" href="style.css">
    <link rel="shortcut icon" href="grootcam.ico">
</head>
<body>
    <main class="control-card">
        <header class="page-header">
            <img src="grootcam.png" alt="Grootcam">
            <div>
                <p class="eyebrow">Remote turret control</p>
                <h1>Grootcam</h1>
            </div>
        </header>

        <section class="status-panel" aria-live="polite">
            <div>
                <span class="status-label">Turret status</span>
                <strong id="turret-status" class="status <?= $isOnline ? 'online' : 'offline' ?>">
                    <?= $isOnline ? 'Online' : 'Offline' ?>
                </strong>
            </div>
            <div class="last-poll">
                <span class="status-label">Last poll</span>
                <time id="last-poll"><?= htmlspecialchars($readDate, ENT_QUOTES, 'UTF-8') ?></time>
            </div>
        </section>

        <form action="index.php" method="post" id="angle-form">
            <div class="angle-heading">
                <div>
                    <span class="status-label">Camera angle</span>
                    <output id="angle-output" for="angle-slider"><?= $angle ?>&deg;</output>
                </div>
                <label class="number-field">
                    <span class="visually-hidden">Angle in degrees</span>
                    <input
                        type="number"
                        id="angle-input"
                        name="angle"
                        min="-90"
                        max="90"
                        step="1"
                        value="<?= $angle ?>"
                        inputmode="numeric"
                        required
                    >
                    <span>°</span>
                </label>
            </div>

            <label class="visually-hidden" for="angle-slider">Camera angle from -90 to 90 degrees</label>
            <input
                type="range"
                id="angle-slider"
                min="-90"
                max="90"
                step="1"
                value="<?= $angle ?>"
            >
            <div class="range-labels" aria-hidden="true">
                <span>-90°</span>
                <span>0°</span>
                <span>90°</span>
            </div>

            <div class="form-footer">
                <p id="update-message" class="update-message <?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?>" role="status">
                    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
        </form>
    </main>

    <script>
        (() => {
            const form = document.getElementById('angle-form');
            const slider = document.getElementById('angle-slider');
            const input = document.getElementById('angle-input');
            const output = document.getElementById('angle-output');
            const message = document.getElementById('update-message');
            const status = document.getElementById('turret-status');
            const lastPoll = document.getElementById('last-poll');

            const setAngle = (value) => {
                const angle = Math.max(-90, Math.min(90, Number.parseInt(value, 10) || 0));
                slider.value = angle;
                input.value = angle;
                output.textContent = `${angle}°`;
            };

            const showMessage = (text, type = '') => {
                message.textContent = text;
                message.className = `update-message ${type}`;
            };

            const submitAngle = async () => {
                if (!form.reportValidity()) {
                    return;
                }

                showMessage('Updating angle…');

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json' },
                        body: new FormData(form)
                    });
                    const data = await response.json();

                    if (!response.ok) {
                        throw new Error(data.error || 'The angle could not be updated.');
                    }

                    setAngle(data.angle);
                    status.textContent = data.online ? 'Online' : 'Offline';
                    status.className = `status ${data.online ? 'online' : 'offline'}`;
                    lastPoll.textContent = data.readDate;
                    showMessage(data.message || 'Angle updated.', 'success');
                } catch (error) {
                    showMessage(error.message, 'error');
                }
            };

            slider.addEventListener('input', () => {
                setAngle(slider.value);
                submitAngle();
            });
            input.addEventListener('input', () => {
                const typedAngle = Number(input.value);
                if (Number.isInteger(typedAngle) && typedAngle >= -90 && typedAngle <= 90) {
                    setAngle(typedAngle);
                }
            });
            input.addEventListener('change', submitAngle);
            form.addEventListener('submit', (event) => {
                event.preventDefault();
                submitAngle();
            });
        })();
    </script>
</body>
</html>

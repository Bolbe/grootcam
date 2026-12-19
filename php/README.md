Project Grootcam

At work, we have a web cam mounted on a turret rotating with a servo-motor.
During the teams meetings, the camera is on and people working remotly can operate (rotate) the camera by loading index.php
index.php presents a slider with an angle going from -90 to +90. If they change this angle, the new value is stored in the database.
On the other end, the camera (grootcam) poll monitor.php. If the angle changes the raspberry pico set the servo-motor to the new angle.
The monitor polling times out at 60, and monitor.php reponds anyway an angle value every 50 seconds even it the values hasn't changed.
This enables the camera to toggle a led signal and restore the servo-motor angle.

- People load index.php in their web browser
- Grootcam poll with monitor.php

In /etc/apache2/sites-available/000-default.conf

	SetEnv GROOTCAM_DB_USER "db_user"
	SetEnv GROOTCAM_DB_PASSWORD "db_password"	


sudo apache2ctl configtest
sudo systemctl reload apache2
# Copilot instructions for Grootcam

## Project shape

Grootcam is split into two independently deployed components:

- `php/` is the Apache/PHP web application backed by MySQL database `grootcam`.
  `index.html` is the browser control page. It calls `angle.php`, which reads the
  current row and accepts a validated angle from `-90` through `90` degrees.
  `monitor.php` is the
  Raspberry Pi Pico endpoint: it records the latest poll, then long-polls the
  database every two seconds until the requested angle changes or 25 iterations
  have elapsed (about 50 seconds).
- `Turret-pico/` is MicroPython firmware for the Raspberry Pi Pico. `main.py`
  connects to one of the networks in `conf.py`, calls
  `monitor.php?myangle=<current angle>`, parses the `angle|timestamp` response,
  and drives the servo and status LEDs. After 30 minutes without resetting its
  boredom timer, it sweeps to `-90`, `90`, and `0` degrees.

The PHP and Pico sides communicate using the deliberately simple text protocol
`<integer angle>|<database read timestamp>`. The database currently uses one
logical turret row, selected by `grootcam_index=1`, with fields for the target
angle, last browser write, and last Pico poll.

## Build, test, lint, and deployment

There is no package manager, build system, automated test suite, or configured
linter in this repository. For local PHP syntax validation, use PHP's built-in
checker on every PHP entry point:

```sh
php -l php/dbconnect.php
php -l php/angle.php
php -l php/monitor.php
```

The production deployment helper copies the complete `php/` directory contents
to the Apache document root:

```sh
./deployphp.sh
```

`deployphp.sh` contains a host-specific source path
(`/home/pangloss/grootcam/php`) and destination
(`/var/www/html/grootcam`); update those paths before using it on another
machine. The web server must provide `GROOTCAM_DB_USER` and
`GROOTCAM_DB_PASSWORD` to PHP, as described in `php/README.md`. After changing
Apache configuration, validate and reload it with:

```sh
sudo apache2ctl configtest
sudo systemctl reload apache2
```

The Pico firmware has no repository-side test runner. Copy `Turret-pico/main.py`
and the locally configured `Turret-pico/conf.py` to the board using the chosen
MicroPython workflow, then validate behavior against the live endpoint and
hardware.

## Repository-specific conventions

- Keep all accepted turret angles within the inclusive `-90..90` range in both
  the PHP request handling and Pico servo handling.
- Preserve the single-row database contract (`grootcam_index=1`) unless the
  browser, monitor endpoint, and firmware are changed together.
- Keep `monitor.php` as a GET-only endpoint. Its long-poll response must remain
  parseable by the Pico as the angle before the first `|` delimiter.
- Treat the poll timestamp as the online signal: the UI considers the turret
  online only when the last poll is no more than 55 seconds old, while the
  monitor loop returns after at most roughly 50 seconds.
- Database credentials belong in Apache environment variables, not in tracked
  PHP files. Pico Wi-Fi credentials and the server URL are configured locally
  in `Turret-pico/conf.py`; do not replace placeholders with real secrets in
  commits.
- `main.py` uses Pico-specific MicroPython APIs and pin assignments: PWM/servo
  on GPIO 0, yellow LED on GPIO 14, and blue LED on GPIO 15. Preserve the
  startup LED sequence, 50 Hz PWM, and the two-second servo settle time unless
  hardware behavior is intentionally being changed.
- `dbconnect.php` enables strict MySQLi errors and returns an explicit HTTP 500
  response for missing or unusable database configuration. Follow that behavior
  rather than silently treating database failures as empty state.
- The monitor endpoint uses the `Europe/Brussels` timezone for its poll
  timestamp. Keep timestamp comparisons and displayed status consistent when
  changing date handling.

## Documentation and operational references

`php/README.md` is the source for the intended browser/Pico polling behavior
and Apache environment-variable setup. `Pico-R3-A4-Pinout.pdf` is the hardware
reference when changing GPIO wiring or servo connections.

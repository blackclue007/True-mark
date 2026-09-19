# TRUEMARK

An XAMPP PHP 8/MySQL attendance foundation with student registration, secure session authentication, face-template enrollment, browser camera checks, location-radius validation, faculty lecture/code controls, attendance records, and audit logging.

## Run locally

1. Start **Apache** and **MySQL** in XAMPP.
2. Import [database/truemark.sql](database/truemark.sql) using phpMyAdmin.
3. Confirm database credentials in [config/config.php](config/config.php) (XAMPP defaults are `root` and blank password).
4. Open `http://localhost/truemark/`.

Default administrator: `admin@truemark.local` / `Admin@123`. Change this password before any real use.

Camera and GPS functionality require `localhost` or HTTPS, a camera-enabled browser, and user permission. Face detection assets are loaded from the face-api CDN; production deployment should self-host, version-pin, and integrity-check those files.

## Security and deployment note

This project uses password hashing, prepared database statements, CSRF tokens, strict sessions, output escaping, uniqueness constraints, and audit records. It is a functional foundation, not a certification-grade biometric or anti-spoofing platform: reliable server-side liveness/anti-spoofing requires a dedicated trusted verification service and suitable hardware, and should be independently security-tested before collecting real biometric data.

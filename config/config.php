<?php
declare(strict_types=1);

const DB_HOST = '127.0.0.1'; const DB_NAME = 'truemark'; const DB_USER = 'root'; const DB_PASS = '';
const APP_NAME = 'TRUEMARK'; const BASE_URL = '/truemark';

/*
 * SMTP credentials are read only from the PHP/Apache environment; do not add
 * real values to this file or commit them to the repository. Configure these
 * variables in Apache's environment or the deployment secret store:
 * SMTP_HOST, SMTP_PORT, SMTP_USERNAME, SMTP_PASSWORD, SMTP_ENCRYPTION,
 * SMTP_FROM_EMAIL, SMTP_FROM_NAME.
 */
define('SMTP_HOST', trim((string)(getenv('SMTP_HOST') ?: '')));
define('SMTP_PORT', (int)(getenv('SMTP_PORT') ?: 587));
define('SMTP_USERNAME', trim((string)(getenv('SMTP_USERNAME') ?: '')));
define('SMTP_PASSWORD', (string)(getenv('SMTP_PASSWORD') ?: ''));
define('SMTP_ENCRYPTION', strtolower(trim((string)(getenv('SMTP_ENCRYPTION') ?: 'tls'))));
define('SMTP_FROM_EMAIL', trim((string)(getenv('SMTP_FROM_EMAIL') ?: '')));
define('SMTP_FROM_NAME', trim((string)(getenv('SMTP_FROM_NAME') ?: '')));

const FACE_THRESHOLD = 0.45; // face-api Euclidean distance; lower is a closer match
date_default_timezone_set('Asia/Kolkata');

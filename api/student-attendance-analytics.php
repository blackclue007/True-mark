<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
require_once __DIR__.'/../includes/attendance-analytics.php';

header('Content-Type: application/json');
$u = user();
if (!$u || $u['role'] !== 'student') {
    http_response_code(401);
    exit(json_encode(['ok' => false, 'success' => false, 'error' => 'Student authentication is required.']));
}

try {
    $analytics = student_attendance_analytics((int)$u['id']);
    echo json_encode(['ok' => true, 'success' => true] + $analytics);
} catch (Throwable $error) {
    error_log('Student attendance analytics failed: '.$error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'success' => false, 'error' => 'Unable to load attendance analytics.']);
}

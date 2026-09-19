<?php
require_once __DIR__.'/../includes/bootstrap.php';
$u = require_role('student');
check_csrf();
header('Content-Type: application/json');
ensure_face_schema();
$data = json_decode(file_get_contents('php://input'), true);
$descriptor = $data['descriptor'] ?? null;
$shots = $data['shots'] ?? null;
if (!valid_face_descriptor($descriptor) || !is_array($shots) || count($shots) !== 3) {
    http_response_code(422);
    exit(json_encode(['ok'=>false,'error'=>'A valid 128-value face descriptor and three captures are required.']));
}
foreach ($shots as $shot) if (!is_string($shot) || !str_starts_with($shot, 'data:image/')) {
    http_response_code(422); exit(json_encode(['ok'=>false,'error'=>'Invalid face capture.']));
}
$pdo = db();
try {
    $pdo->beginTransaction();
    // A new enrollment deliberately replaces an earlier (including legacy) template.
    // The descriptor is the only value used for recognition; captures are retained for enrollment records.
    $q = $pdo->prepare('INSERT INTO face_data (student_id,front_image,left_image,right_image,descriptor) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE front_image=VALUES(front_image),left_image=VALUES(left_image),right_image=VALUES(right_image),descriptor=VALUES(descriptor),created_at=CURRENT_TIMESTAMP');
    $q->execute([$u['id'],$shots[0],$shots[1],$shots[2],json_encode(array_values(array_map('floatval',$descriptor)), JSON_THROW_ON_ERROR)]);
    $pdo->prepare('UPDATE students SET face_registered=1 WHERE id=?')->execute([$u['id']]);
    audit($u['id'],null,'face_registered');
    $pdo->commit();
    echo json_encode(['ok'=>true]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500); echo json_encode(['ok'=>false,'error'=>'Could not save face enrollment. Please try again.']);
}

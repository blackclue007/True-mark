<?php
require_once __DIR__.'/../includes/bootstrap.php';
$u = require_role('student');
header('Content-Type: application/json');
ensure_face_schema();
$q = db()->prepare('SELECT descriptor FROM face_data WHERE student_id=? LIMIT 1');
$q->execute([$u['id']]);
$rawDescriptor = $q->fetchColumn();
$descriptor = is_string($rawDescriptor) ? json_decode($rawDescriptor, true) : null;
if (!valid_face_descriptor($descriptor)) {
    http_response_code(422); exit(json_encode(['ok'=>false,'error'=>'Face not registered. Please register your face again.']));
}
echo json_encode(['ok'=>true,'descriptor'=>array_map('floatval',$descriptor)]);

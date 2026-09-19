<?php
require_once __DIR__.'/../includes/bootstrap.php';
$u = require_role('admin', 'faculty', 'super_admin');
check_csrf(); header('Content-Type: application/json'); ensure_lecture_schema();
$data = json_decode(file_get_contents('php://input'), true) ?: [];
$id = (int)($data['lecture_id'] ?? 0);
$lecture = lecture_owned_by($id, (int)$u['id']);
if (!$lecture || $lecture['status'] !== 'live') exit(json_encode(['ok'=>false,'error'=>'This lecture has already ended.']));
$q = db()->prepare("UPDATE lectures SET status='ended',attendance_code=NULL,attendance_code_hash=NULL,code_expires_at=NOW(),code_expired=1,ended_at=NOW(),ended_by=? WHERE id=? AND status='live'");
$q->execute([$u['id'], $id]);
if ($q->rowCount() !== 1) exit(json_encode(['ok'=>false,'error'=>'This lecture has already ended.']));
audit(null, $id, 'lecture_ended', 'Ended by faculty '.$u['id']);
echo json_encode(['ok'=>true,'success'=>true]);

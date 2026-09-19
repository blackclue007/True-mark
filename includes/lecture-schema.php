<?php
declare(strict_types=1);

function ensure_lecture_schema(): void {
    static $ready = false;
    if ($ready) return;
    $pdo = db();
    $columns = $pdo->query('SHOW COLUMNS FROM lectures')->fetchAll(PDO::FETCH_ASSOC);
    $names = array_column($columns, 'Field');
    if (!in_array('attendance_code', $names, true)) $pdo->exec('ALTER TABLE lectures ADD COLUMN attendance_code CHAR(6) NULL AFTER attendance_code_hash');
    if (!in_array('started_at', $names, true)) $pdo->exec('ALTER TABLE lectures ADD COLUMN started_at DATETIME NULL AFTER code_expires_at');
    if (!in_array('ended_at', $names, true)) $pdo->exec('ALTER TABLE lectures ADD COLUMN ended_at DATETIME NULL AFTER started_at');
    if (!in_array('ended_by', $names, true)) $pdo->exec('ALTER TABLE lectures ADD COLUMN ended_by INT NULL AFTER ended_at');
    if (!in_array('code_expired', $names, true)) $pdo->exec('ALTER TABLE lectures ADD COLUMN code_expired TINYINT(1) NOT NULL DEFAULT 0 AFTER code_expires_at');
    $pdo->exec("UPDATE lectures SET status='ended', attendance_code=NULL, attendance_code_hash=NULL, code_expires_at=NOW(), code_expired=1, ended_at=COALESCE(ended_at,NOW()) WHERE status IN ('locked','completed','cancelled')");
    $pdo->exec("ALTER TABLE lectures MODIFY COLUMN status ENUM('upcoming','live','ended') NOT NULL DEFAULT 'upcoming'");
    $ready = true;
}

function lecture_owned_by(int $lectureId, int $adminId): ?array {
    ensure_lecture_schema();
    $q = db()->prepare('SELECT * FROM lectures WHERE id=? AND admin_id=? LIMIT 1');
    $q->execute([$lectureId, $adminId]);
    return $q->fetch() ?: null;
}

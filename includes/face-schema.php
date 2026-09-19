<?php
declare(strict_types=1);
function ensure_face_schema(): void {
    static $ready = false;
    if ($ready) return;
    $pdo = db();
    $faceDefinition = $pdo->query('SHOW COLUMNS FROM face_data')->fetchAll(PDO::FETCH_ASSOC);
    $faceColumns = array_column($faceDefinition, 'Field');
    if (!in_array('descriptor',$faceColumns,true)) {
        $pdo->exec('ALTER TABLE face_data ADD COLUMN descriptor LONGTEXT NULL AFTER right_image');
        if (in_array('embedding',$faceColumns,true)) $pdo->exec("UPDATE face_data SET descriptor=embedding WHERE descriptor IS NULL OR descriptor='' ");
    } else {
        // Descriptors are JSON arrays and must never be truncated by a legacy VARCHAR/TEXT column.
        $descriptorColumn = current(array_filter($faceDefinition, fn(array $column): bool => $column['Field'] === 'descriptor'));
        $descriptorType = strtolower((string)($descriptorColumn['Type'] ?? ''));
        if ($descriptorType !== 'json' && !str_contains($descriptorType, 'longtext')) {
            $pdo->exec('ALTER TABLE face_data MODIFY COLUMN descriptor LONGTEXT NULL');
        }
    }
    $faceColumns = $pdo->query('SHOW COLUMNS FROM face_data')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('created_at',$faceColumns,true)) $pdo->exec('ALTER TABLE face_data ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP');
    $attendanceColumns = $pdo->query('SHOW COLUMNS FROM attendance')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('face_distance',$attendanceColumns,true)) $pdo->exec('ALTER TABLE attendance ADD COLUMN face_distance DECIMAL(8,6) NULL AFTER face_score');
    if (!in_array('face_confidence',$attendanceColumns,true)) $pdo->exec('ALTER TABLE attendance ADD COLUMN face_confidence DECIMAL(6,2) NULL AFTER face_distance');
    $ready = true;
}
function valid_face_descriptor(mixed $descriptor): bool {
    if (!is_array($descriptor) || count($descriptor)!==128) return false;
    foreach ($descriptor as $value) {
        if (!is_numeric($value)) return false;
        $number = (float)$value;
        if (!is_finite($number) || abs($number) > 10) return false;
    }
    return true;
}
function face_distance(array $stored,array $live): float {
    $sum=0.0; for ($i=0;$i<128;$i++) $sum+=((float)$stored[$i]-(float)$live[$i])**2;
    return sqrt($sum);
}

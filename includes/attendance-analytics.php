<?php
declare(strict_types=1);

/**
 * Returns attendance figures for lectures a student was eligible to attend.
 * A lecture becomes eligible for absence reporting only after it has ended,
 * preventing an in-progress lecture from being counted as an absence.
 */
function student_attendance_analytics(int $studentId): array {
    $studentQuery = db()->prepare('SELECT department, year FROM students WHERE id=? LIMIT 1');
    $studentQuery->execute([$studentId]);
    $student = $studentQuery->fetch();
    if (!$student) {
        return ['summary' => attendance_summary(0, 0), 'subjects' => [], 'trend' => []];
    }

    $eligibility = "LOWER(TRIM(l.department))=LOWER(TRIM(?))
        AND LOWER(TRIM(l.year))=LOWER(TRIM(?))
        AND (l.status='ended' OR TIMESTAMP(l.lecture_date, l.end_time) <= NOW() OR a.id IS NOT NULL)";
    $params = [$studentId, $student['department'], $student['year']];
    $from = " FROM lectures l
        LEFT JOIN attendance a ON a.lecture_id=l.id AND a.student_id=? AND a.status IN ('present','manual')
        WHERE $eligibility";

    $summaryQuery = db()->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(a.id IS NOT NULL), 0) AS present" . $from);
    $summaryQuery->execute($params);
    $summaryRow = $summaryQuery->fetch();
    $summary = attendance_summary((int)$summaryRow['total'], (int)$summaryRow['present']);

    $subjectsQuery = db()->prepare("SELECT l.subject, COUNT(*) AS total, COALESCE(SUM(a.id IS NOT NULL), 0) AS present" . $from . " GROUP BY l.subject ORDER BY l.subject");
    $subjectsQuery->execute($params);
    $subjects = array_map(static function (array $row): array {
        return array_merge(['subject' => $row['subject']], attendance_summary((int)$row['total'], (int)$row['present']));
    }, $subjectsQuery->fetchAll());

    $trendQuery = db()->prepare("SELECT DATE_SUB(l.lecture_date, INTERVAL WEEKDAY(l.lecture_date) DAY) AS week_start,
            COUNT(*) AS total, COALESCE(SUM(a.id IS NOT NULL), 0) AS present" . $from .
        " GROUP BY week_start ORDER BY week_start ASC");
    $trendQuery->execute($params);
    $trend = array_map(static function (array $row): array {
        return [
            'period' => date('d M Y', strtotime($row['week_start'])),
            'start_date' => $row['week_start'],
            'percentage' => attendance_summary((int)$row['total'], (int)$row['present'])['percentage'],
        ];
    }, $trendQuery->fetchAll());

    return compact('summary', 'subjects', 'trend');
}

function attendance_summary(int $total, int $present): array {
    $present = min($present, $total);
    $percentage = $total ? round(($present / $total) * 100, 2) : 0;
    return ['total' => $total, 'present' => $present, 'absent' => $total - $present, 'percentage' => $percentage];
}

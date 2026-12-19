<?php
require_once __DIR__ . '/../../config/db.php';
app_session_start();

if (!isset($_SESSION['access'], $_SESSION['id'], $_SESSION['name'])) {
    header('Location: ' . app_url('index.php'));
    exit;
}

if ((int)$_SESSION['access'] !== 1) {
    http_response_code(403);
    die('Unauthorized Access');
}

csrf_require_post();

$teacherId = $_SESSION['id'];
$teacherName = $_SESSION['name'];

function teacher_is_allocated(mysqli $db, string $teacherId, string $standard, string $section, ?string $subject = null): bool {
    if ($teacherId === '' || $standard === '' || $section === '') {
        return false;
    }
    if ($subject !== null && $subject !== '') {
        $stmt = $db->prepare(
            'SELECT 1 FROM teacher_subject_allocation
             WHERE teacher_id = ? AND standard = ? AND section = ? AND subject_name = ?
             LIMIT 1'
        );
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('ssss', $teacherId, $standard, $section, $subject);
    } else {
        $stmt = $db->prepare(
            'SELECT 1 FROM teacher_subject_allocation
             WHERE teacher_id = ? AND standard = ? AND section = ?
             LIMIT 1'
        );
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('sss', $teacherId, $standard, $section);
    }
    $stmt->execute();
    $ok = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $ok;
}

function teacher_can_access_student(mysqli $db, string $teacherId, string $studentId): bool {
    if ($teacherId === '' || $studentId === '') {
        return false;
    }
    $stmt = $db->prepare(
        'SELECT 1 FROM student_info si
         INNER JOIN teacher_subject_allocation tsa
           ON tsa.standard = si.standard AND tsa.section = si.section AND tsa.teacher_id = ?
         WHERE si.id = ? LIMIT 1'
    );
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('ss', $teacherId, $studentId);
    $stmt->execute();
    $ok = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $ok;
}

function teacher_allocated_standards(mysqli $db, string $teacherId): array {
    $standards = [];
    $stmt = $db->prepare(
        'SELECT DISTINCT standard FROM teacher_subject_allocation WHERE teacher_id = ? ORDER BY standard'
    );
    if (!$stmt) {
        return $standards;
    }
    $stmt->bind_param('s', $teacherId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $standards[] = (string)$row['standard'];
    }
    $stmt->close();
    return $standards;
}

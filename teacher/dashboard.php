<?php
$pageTitle = 'Dashboard';
include __DIR__ . '/includes/teacher_header.php';

$conn = db_mysqli();
$teacherId = (string)$_SESSION['id'];
$today = date('Y-m-d');

function dash_count(mysqli $conn, string $sql): int {
    $res = $conn->query($sql);
    if (!$res) {
        return 0;
    }
    $row = $res->fetch_assoc();
    return (int)($row['c'] ?? 0);
}

function dash_count_stmt(mysqli $conn, string $sql, string $types, array $params): int {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return 0;
    }
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    return (int)($row['c'] ?? 0);
}

$hwCount = dash_count_stmt($conn, 'SELECT COUNT(*) AS c FROM homeworks WHERE teacher_id = ?', 's', [$teacherId]);
$attCount = dash_count_stmt($conn, 'SELECT COUNT(*) AS c FROM attendance WHERE markedBy = ? AND date = ?', 'ss', [$teacherId, $today]);
$annCount = dash_count_stmt($conn, 'SELECT COUNT(*) AS c FROM notification WHERE id = ? AND status = 0', 's', [$teacherId]);

$scheduleStmt = $conn->prepare('SELECT DISTINCT standard, section FROM teacher_subject_allocation WHERE teacher_id = ?');
$scheduleQ = false;
if ($scheduleStmt) {
    $scheduleStmt->bind_param('s', $teacherId);
    $scheduleStmt->execute();
    $scheduleQ = $scheduleStmt->get_result();
}

$pendingAttendance = dash_count_stmt($conn,
    'SELECT COUNT(*) AS c FROM teacher_subject_allocation tsa
     WHERE tsa.teacher_id = ?
       AND NOT EXISTS (SELECT 1 FROM attendance a WHERE a.date = ? AND a.markedBy = ?)',
    'sss',
    [$teacherId, $today, $teacherId]
);

$pendingMarks = 0;
if (db_table_exists($conn, 'exams') && db_table_exists($conn, 'marks_master')) {
    $pendingMarks = dash_count_stmt($conn,
        'SELECT COUNT(*) AS c FROM exams e
         WHERE e.created_by = ?
           AND NOT EXISTS (SELECT 1 FROM marks_master mm WHERE mm.exam_id = e.exam_id)',
        's',
        [$teacherId]
    );}
?>

<!-- ======= Sidebar ======= -->
<aside id="sidebar" class="sidebar">
  <div id="sidebar-container"></div>
  <script src="<?= e(app_url('teacher/includes/loadteacherSidebar.js')) ?>"></script>
</aside>

<main id="main" class="main">

<!-- PAGE TITLE -->
<div class="pagetitle">
  <h1>Teacher Dashboard</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
      <li class="breadcrumb-item active">Dashboard</li>
    </ol>
  </nav>
</div>

<section class="section dashboard">

  <!-- SUMMARY CARDS -->
  <div class="row">

    <div class="col-lg-4 col-md-6 d-flex">
      <div class="card info-card w-100 h-100">
        <div class="card-body">
          <h5 class="card-title">Homeworks Assigned</h5>
          <div class="d-flex align-items-center">
            <i class="bi bi-journal-text info-icon"></i>
            <div class="ps-3">
              <h6><?= $hwCount; ?></h6>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-4 col-md-6 d-flex">
      <div class="card info-card w-100 h-100">
        <div class="card-body">
          <h5 class="card-title">Attendance Marked Today</h5>
          <div class="d-flex align-items-center">
            <i class="bi bi-clipboard-check info-icon"></i>
            <div class="ps-3">
              <h6><?= $attCount; ?></h6>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-4 col-md-6 d-flex">
      <div class="card info-card w-100 h-100">
        <div class="card-body">
          <h5 class="card-title">Announcements Sent</h5>
          <div class="d-flex align-items-center">
            <i class="bi bi-megaphone info-icon"></i>
            <div class="ps-3">
              <h6><?= $annCount; ?></h6>
            </div>
          </div>
        </div>
      </div>
    </div>

  </div>

  <!-- NEW DASHBOARD ROW -->
<div class="row mt-4">

  <!-- TODAY'S CLASSES -->
  <div class="col-lg-4 col-md-6 d-flex">
    <div class="card w-100 h-100">
      <div class="card-body">
        <h5 class="card-title">📅 Today’s Classes</h5>
        <ul class="list-unstyled mb-0">
          <?php if ($scheduleQ && $scheduleQ->num_rows > 0) {
            while ($r = $scheduleQ->fetch_assoc()) { ?>
              <li>• Class <?= e((string)$r['standard']) ?><?= e((string)$r['section']) ?></li>
          <?php }} else { ?>
              <li>No classes assigned</li>
          <?php } ?>
        </ul>
      </div>
    </div>
  </div>

  <!-- PENDING TASKS -->
  <div class="col-lg-4 col-md-6 d-flex">
    <div class="card w-100 h-100">
      <div class="card-body">
        <h5 class="card-title">⚠️ Pending Tasks</h5>
        <ul class="list-unstyled mb-0">
          <li>• Attendance pending – <?= $pendingAttendance; ?> classes</li>
          <li>• Marks pending – <?= $pendingMarks; ?> exams</li>
        </ul>
      </div>
    </div>
  </div>

  <!-- QUICK ACTIONS -->
  <div class="col-lg-4 col-md-6 d-flex">
    <div class="card w-100 h-100">
      <div class="card-body">
        <h5 class="card-title">🚀 Quick Actions</h5>
        <div class="d-flex flex-wrap gap-2">
          <a href="attendance.php" class="btn btn-primary btn-sm">Mark Attendance</a>
          <a href="add_homework.php" class="btn btn-success btn-sm">Add Homework</a>
          <a href="add_marks.php" class="btn btn-warning btn-sm">Enter Marks</a>
        </div>
      </div>
    </div>
  </div>

</div>

</section>
</main>

<?php include __DIR__ . '/includes/teacher_footer.php'; ?>

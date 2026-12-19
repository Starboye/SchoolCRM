<?php
require_once __DIR__ . '/includes/teacher_auth.php';

$teacher_id = $teacherId;

$conn = db_mysqli();

/* ---------------- AJAX HANDLERS ---------------- */
if (isset($_GET['action'])) {

    if ($_GET['action'] === 'sections') {
        $standard = trim((string)($_GET['standard'] ?? ''));
        echo "<option value=''>Select</option>";
        $stmt = $conn->prepare(
            'SELECT DISTINCT section FROM teacher_subject_allocation
             WHERE teacher_id = ? AND standard = ? ORDER BY section'
        );
        $stmt->bind_param('ss', $teacher_id, $standard);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($r = $res->fetch_assoc()) {
            echo "<option value='" . e((string)$r['section']) . "'>" . e((string)$r['section']) . "</option>";
        }
        $stmt->close();
        exit;
    }

    if ($_GET['action'] === 'students') {
        $standard = trim((string)($_GET['standard'] ?? ''));
        $section  = trim((string)($_GET['section'] ?? ''));
        echo "<option value=''>Select</option>";
        if (teacher_is_allocated($conn, (string)$teacher_id, $standard, $section)) {
            $stmt = $conn->prepare("
                SELECT id, name
                FROM student_info
                WHERE standard = ? AND section = ?
                ORDER BY name
            ");
            $stmt->bind_param('ss', $standard, $section);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($r = $res->fetch_assoc()) {
                echo "<option value='" . e((string)$r['id']) . "'>" . e((string)$r['name']) . " (" . e((string)$r['id']) . ")</option>";
            }
            $stmt->close();
        }
        exit;
    }
}

/* ---------------- FORM SUBMIT ---------------- */
$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $message     = trim((string)($_POST['message'] ?? ''));
    $target_type = (string)($_POST['target_type'] ?? '');
    $standard    = trim((string)($_POST['standard'] ?? ''));
    $section     = trim((string)($_POST['section'] ?? ''));
    $student_id  = trim((string)($_POST['student_id'] ?? ''));
    $receiver_id = '';

    if ($target_type === 'all') {
        $msg = "School-wide announcements can only be sent by administrators.";
    } elseif ($target_type === 'class') {
        if (!teacher_is_allocated($conn, (string)$teacher_id, $standard, $section)) {
            $msg = "You are not allocated to this class.";
        } else {
            $receiver_id = strtoupper("CLASS_{$standard}_{$section}");
        }
    } elseif ($target_type === 'student') {
        if ($student_id === '' || !teacher_can_access_student($conn, (string)$teacher_id, $student_id)) {
            $msg = "Selected student is not in your allocated classes.";
        } else {
            $receiver_id = $student_id;
        }
    } else {
        $msg = "Invalid announcement target.";
    }

    if ($receiver_id !== '' && $message !== '') {
        $date = date("Y-m-d");
        $time = date("H:i");
        $status = 0;

        $stmt = $conn->prepare("
            INSERT INTO notification
            (id, notification, sentBy, date, time, status)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "sssssi",
            $receiver_id,
            $message,
            $teacher_id,
            $date,
            $time,
            $status
        );

        if ($stmt->execute()) {
            $msg = "Announcement sent successfully";
        } else {
            $msg = "Failed to send announcement";
        }
        $stmt->close();
    } elseif ($msg === '' && $message === '') {
        $msg = "Announcement message cannot be empty.";
    }
}

$pageTitle = 'Add Announcement';
include __DIR__ . '/includes/teacher_header.php';
?>
<aside id="sidebar" class="sidebar">
  <div id="sidebar-container"></div>
  <script src="<?= e(app_url('teacher/includes/loadteacherSidebar.js')) ?>"></script>
</aside>

<main id="main" class="main">
<div class="container mt-4">

    <h4>Add Announcement</h4>

    <?php if ($msg): ?>
        <div class="alert alert-info"><?= e($msg) ?></div>
    <?php endif; ?>

    <form method="POST">
        <?= csrf_field() ?>

        <div class="mb-3">
            <label>Send To</label>
                <select name="target_type" class="form-control" onchange="toggleTarget(this)" required>
                    <option value="class">Entire Class</option>
                    <option value="student">Single Student</option>
                </select>

        </div>

        

        <div id="classBox">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label>Class</label>
                    <select id="standard" name="standard" class="form-control"
                            onchange="loadSections()" >
                        <option value="">Select</option>
                        <?php
                        foreach (teacher_allocated_standards($conn, (string)$teacher_id) as $stdOption) {
                            echo "<option value='" . e($stdOption) . "'>" . e($stdOption) . "</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label>Section</label>
                    <select id="section" name="section" class="form-control"
                            onchange="loadStudents()">
                        <option value="">Select</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="mb-3" id="studentBox" style="display:none;">
            <label>Select Student</label>
            <select id="student_id" name="student_id" class="form-control"></select>
        </div>

        <div class="mb-3">
            <label>Announcement</label>
            <textarea name="message" class="form-control" rows="4" required></textarea>
        </div>

        <button class="btn btn-primary">Send Announcement</button>

    </form>

</div>
</main>

<script>
function loadSections() {
    const standard = document.getElementById("standard").value;
    fetch(`add_announcement.php?action=sections&standard=${standard}`)
        .then(res => res.text())
        .then(data => document.getElementById("section").innerHTML = data);
}

function loadStudents() {
    const standard = document.getElementById("standard").value;
    const section  = document.getElementById("section").value;

    fetch(`add_announcement.php?action=students&standard=${standard}&section=${section}`)
        .then(res => res.text())
        .then(data => document.getElementById("student_id").innerHTML = data);
}

function toggleTarget(sel) {
    document.getElementById("classBox").style.display =
        (sel.value !== 'all') ? 'block' : 'none';

    document.getElementById("studentBox").style.display =
        (sel.value === 'student') ? 'block' : 'none';
}
</script>

<?php include __DIR__ . '/includes/teacher_footer.php'; ?>

<?php
require_once __DIR__ . '/includes/teacher_auth.php';

$teacher_id = $teacherId;

$conn = db_mysqli();

/* ---------------- AJAX HANDLERS ---------------- */
if (isset($_GET['action'])) {

    /* Load sections by class */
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

    /* Load subjects by class + section */
    if ($_GET['action'] === 'subjects') {
        $standard = trim((string)($_GET['standard'] ?? ''));
        $section  = trim((string)($_GET['section'] ?? ''));
        echo "<option value=''>Select</option>";
        if (teacher_is_allocated($conn, (string)$teacher_id, $standard, $section)) {
            $stmt = $conn->prepare(
                'SELECT DISTINCT subject_name FROM teacher_subject_allocation
                 WHERE teacher_id = ? AND standard = ? AND section = ?
                 ORDER BY subject_name'
            );
            $stmt->bind_param('sss', $teacher_id, $standard, $section);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($r = $res->fetch_assoc()) {
                echo "<option value='" . e((string)$r['subject_name']) . "'>" . e((string)$r['subject_name']) . "</option>";
            }
            $stmt->close();
        }
        exit;
    }

    /* Load students by class + section */
    if ($_GET['action'] === 'students') {
        $standard = trim((string)($_GET['standard'] ?? ''));
        $section  = trim((string)($_GET['section'] ?? ''));
        echo "<option value=''>Select</option>";
        if (teacher_is_allocated($conn, (string)$teacher_id, $standard, $section)) {
            $stmt = $conn->prepare(
                'SELECT id, name FROM student_info
                 WHERE standard = ? AND section = ?
                 ORDER BY name'
            );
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

    $standard    = trim((string)($_POST['standard'] ?? ''));
    $section     = trim((string)($_POST['section'] ?? ''));
    $subject     = trim((string)($_POST['subject_name'] ?? ''));
    $date        = trim((string)($_POST['date'] ?? ''));
    $title       = trim((string)($_POST['title'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $target_type = (string)($_POST['target_type'] ?? '');
    $student_id  = ($target_type === 'student') ? trim((string)($_POST['student_id'] ?? '')) : null;

    if (!teacher_is_allocated($conn, (string)$teacher_id, $standard, $section, $subject)) {
        $msg = "You are not allocated to this class and subject.";
    } elseif ($target_type === 'student' && ($student_id === null || $student_id === '' || !teacher_can_access_student($conn, (string)$teacher_id, $student_id))) {
        $msg = "Selected student is not in your allocated classes.";
    } else {
        $sql = "INSERT INTO homeworks
                (subject_name, teacher_id, standard, section, date, title, description, target_type, student_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssssssss",
            $subject,
            $teacher_id,
            $standard,
            $section,
            $date,
            $title,
            $description,
            $target_type,
            $student_id
        );

        if ($stmt->execute()) {
            $msg = "Homework added successfully";
        } else {
            $msg = "Failed to add homework";
        }
        $stmt->close();
    }
}

$pageTitle = 'Add Homework';
include __DIR__ . '/includes/teacher_header.php';
?>
<aside id="sidebar" class="sidebar">
  <div id="sidebar-container"></div>
  <script src="<?= e(app_url('teacher/includes/loadteacherSidebar.js')) ?>"></script>
</aside>

<main id="main" class="main">
<div class="container mt-4">

    <h4>Add Homework</h4>

    <?php if ($msg): ?>
        <div class="alert alert-info"><?= e($msg) ?></div>
    <?php endif; ?>

    <form method="POST">
        <?= csrf_field() ?>

        <!-- Class / Section / Subject -->
        <div class="row mb-3">
            <div class="col-md-3">
                <label>Class</label>
                <select id="standard" name="standard" class="form-control" onchange="loadSections()" required>
                    <option value="">Select</option>
                    <?php
                    foreach (teacher_allocated_standards($conn, (string)$teacher_id) as $stdOption) {
                        echo "<option value='" . e($stdOption) . "'>" . e($stdOption) . "</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="col-md-3">
                <label>Section</label>
                <select id="section" name="section" class="form-control"
                        onchange="loadSubjects();loadStudents();" required>
                    <option value="">Select</option>
                </select>
            </div>

            <div class="col-md-6">
                <label>Subject</label>
                <select id="subject" name="subject_name" class="form-control" required>
                    <option value="">Select</option>
                </select>
            </div>
        </div>

        <!-- Target -->
        <div class="mb-3">
            <label>Assign To</label>
            <select name="target_type" class="form-control" onchange="toggleStudent(this)" required>
                <option value="class">Entire Class</option>
                <option value="student">Single Student</option>
            </select>
        </div>

        <div class="mb-3" id="studentBox" style="display:none;">
            <label>Select Student</label>
            <select id="student_id" name="student_id" class="form-control"></select>
        </div>

        <!-- Homework -->
        <div class="mb-3">
            <label>Date</label>
            <input type="date" name="date" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>Title</label>
            <input type="text" name="title" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>Description</label>
            <textarea name="description" class="form-control" rows="4" required></textarea>
        </div>

        <button class="btn btn-primary">Add Homework</button>

    </form>

</div>
</main>

<script>
function loadSections() {
    const standard = document.getElementById("standard").value;
    fetch(`add_homework.php?action=sections&standard=${standard}`)
        .then(res => res.text())
        .then(data => document.getElementById("section").innerHTML = data);
}

function loadSubjects() {
    const standard = document.getElementById("standard").value;
    const section  = document.getElementById("section").value;

    fetch(`add_homework.php?action=subjects&standard=${standard}&section=${section}`)
        .then(res => res.text())
        .then(data => document.getElementById("subject").innerHTML = data);
}

function loadStudents() {
    const standard = document.getElementById("standard").value;
    const section  = document.getElementById("section").value;

    fetch(`add_homework.php?action=students&standard=${standard}&section=${section}`)
        .then(res => res.text())
        .then(data => document.getElementById("student_id").innerHTML = data);
}

function toggleStudent(sel) {
    document.getElementById("studentBox").style.display =
        (sel.value === 'student') ? 'block' : 'none';
}
</script>

<?php include __DIR__ . '/includes/teacher_footer.php'; ?>

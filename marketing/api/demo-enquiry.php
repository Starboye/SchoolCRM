<?php
declare(strict_types=1);

/**
 * Public endpoint for CampusToday marketing demo enquiries.
 * Stores enquiries in asimos.marketing_demo_enquiries.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function respond(int $status, array $payload): never {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, ['success' => false, 'message' => 'Method not allowed.']);
}

$origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
if ($origin !== '') {
    $originHost = strtolower((string)parse_url($origin, PHP_URL_HOST));
    if (!in_array($originHost, ['campustoday.in', 'www.campustoday.in'], true)) {
        respond(403, ['success' => false, 'message' => 'Request origin not allowed.']);
    }
}

$input = $_POST;
if (!$input) {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw ?: '', true);
    if (is_array($decoded)) {
        $input = $decoded;
    }
}

// Honeypot: silently accept bots without saving their submission.
if (trim((string)($input['website'] ?? '')) !== '') {
    respond(200, ['success' => true, 'message' => 'Thank you! Your request has been received. Our team will contact you within 24 hours.']);
}

function field(array $data, string $key, int $max): string {
    $value = trim((string)($data[$key] ?? ''));
    if (strlen($value) > $max) {
        respond(422, ['success' => false, 'message' => 'One or more fields are too long.']);
    }
    return $value;
}

$school = field($input, 'schoolName', 180);
$name = field($input, 'contactName', 120);
$designation = field($input, 'designation', 100);
$phone = field($input, 'phone', 30);
$email = field($input, 'email', 190);
$schoolType = field($input, 'schoolType', 100);
$strength = field($input, 'studentStrength', 60);
$requirements = field($input, 'requirements', 4000);

$allowedDesignations = [
    'Owner / Trustee / Correspondent',
    'Director',
    'Principal / Vice Principal',
    'Administrative Officer',
    'Other',
];
$allowedSchoolTypes = [
    'Matriculation School',
    'CBSE / ICSE School',
    'State Board School',
    'Higher Secondary School',
    'Group of Schools / Trust',
];
$allowedStrengths = [
    'Up to 300 students',
    '301 - 800 students',
    '801 - 1,500 students',
    '1,500+ students',
];

if (strlen($school) < 2 || strlen($name) < 2 ||
    !in_array($designation, $allowedDesignations, true) ||
    !preg_match('/^[+0-9()\\s-]{8,30}$/', $phone) ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    !in_array($schoolType, $allowedSchoolTypes, true) ||
    !in_array($strength, $allowedStrengths, true)) {
    respond(422, ['success' => false, 'message' => 'Please check the required fields and try again.']);
}

try {
    require_once dirname(__DIR__, 2) . '/config/db.php';
    $pdo = db();

    // Store only a one-way hash of the IP address for basic abuse throttling;
    // the raw IP address is never written to the database.
    $remoteAddress = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $ipHash = $remoteAddress !== '' ? hash('sha256', $remoteAddress . '|campustoday-demo-enquiry') : null;

    if ($ipHash !== null) {
        $limit = $pdo->prepare(
            'SELECT COUNT(*) FROM marketing_demo_enquiries
             WHERE ip_hash = :ip_hash AND created_at >= (NOW() - INTERVAL 1 HOUR)'
        );
        $limit->execute(['ip_hash' => $ipHash]);
        if ((int)$limit->fetchColumn() >= 5) {
            respond(429, ['success' => false, 'message' => 'Too many requests. Please try again later or contact us directly.']);
        }
    }

    // Generate a non-sequential, unique public reference code.
    $referenceCode = 'CT-' . strtoupper(bin2hex(random_bytes(5)));

    $stmt = $pdo->prepare(
        'INSERT INTO marketing_demo_enquiries
            (reference_code, school_name, contact_name, designation, phone, email, school_type, student_strength, requirements, ip_hash)
         VALUES
            (:reference_code, :school_name, :contact_name, :designation, :phone, :email, :school_type, :student_strength, :requirements, :ip_hash)'
    );
    $stmt->execute([
        'reference_code' => $referenceCode,
        'school_name' => $school,
        'contact_name' => $name,
        'designation' => $designation,
        'phone' => $phone,
        'email' => $email,
        'school_type' => $schoolType,
        'student_strength' => $strength,
        'requirements' => $requirements !== '' ? $requirements : null,
        'ip_hash' => $ipHash,
    ]);

    respond(201, [
        'success' => true,
        'message' => 'Your request has been received.',
        'reference' => $referenceCode,
    ]);
} catch (Throwable $e) {
    error_log('CampusToday demo enquiry save failed: ' . $e->getMessage());
    respond(500, ['success' => false, 'message' => 'We could not save your request right now. Please email asimos.webtech@gmail.com or call +91 95855 73341.']);
}

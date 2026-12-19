<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_login(0);

header('Content-Type: application/json; charset=utf-8');

$id = (string)$_SESSION['id'];
$date = date('Y-m-d');
$conn = db_mysqli();
$stmt = $conn->prepare('SELECT status FROM attendance WHERE id = ? AND date = ? LIMIT 1');
$stmt->bind_param('ss', $id, $date);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

echo json_encode(['result' => $row ?: null]);

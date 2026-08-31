<?php
session_start();
require_once '../db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['report_id'], $input['status'])) {
    echo json_encode(['success' => false, 'message' => 'Missing fields']);
    exit;
}

$report_id = intval($input['report_id']);
$status = $input['status'];
$note = isset($input['note']) ? trim($input['note']) : '';
$authority = isset($input['authority']) ? trim($input['authority']) : null;

$allowed_statuses = ['pending', 'in_progress', 'resolved', 'transferred'];
if (!in_array($status, $allowed_statuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM reports WHERE id = ?");
$stmt->execute([$report_id]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Report not found']);
    exit;
}

$stmt = $pdo->prepare("UPDATE reports SET status = ? WHERE id = ?");
if (!$stmt->execute([$status, $report_id])) {
    echo json_encode(['success' => false, 'message' => 'Failed to update report']);
    exit;
}

$stmt = $pdo->prepare("INSERT INTO report_history (report_id, status, note, authority) VALUES (?, ?, ?, ?)");
$stmt->execute([$report_id, $status, $note, $authority]);

echo json_encode(['success' => true, 'message' => 'Report updated successfully']);
?>
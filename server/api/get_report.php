<?php
session_start();
require_once '../db.php';
header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Report id required']);
    exit;
}

$id = intval($_GET['id']);
$stmt = $pdo->prepare("SELECT r.*, u.name AS user_name, u.email AS user_email 
                        FROM reports r 
                        JOIN users u ON r.user_id = u.id 
                        WHERE r.id = ?");
$stmt->execute([$id]);
$report = $stmt->fetch();

if (!$report) {
    echo json_encode(['success' => false, 'message' => 'Report not found']);
    exit;
}

// Cast numeric fields
$report['id'] = (int)$report['id'];
$report['user_id'] = (int)$report['user_id'];
$report['lat'] = (float)$report['lat'];
$report['lng'] = (float)$report['lng'];

// Fetch history
$stmt = $pdo->prepare("SELECT * FROM report_history WHERE report_id = ? ORDER BY created_at ASC");
$stmt->execute([$id]);
$report['history'] = $stmt->fetchAll();

echo json_encode(['success' => true, 'report' => $report]);
?>
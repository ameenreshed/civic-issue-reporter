<?php
session_start();
require_once '../db.php';
header('Content-Type: application/json');

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

// Optional filters via query params
$status = isset($_GET['status']) ? $_GET['status'] : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';
$for_user = isset($_GET['user_id']) ? intval($_GET['user_id']) : null;

$sql = "SELECT r.*, u.name AS user_name, u.email AS user_email 
        FROM reports r 
        JOIN users u ON r.user_id = u.id 
        WHERE 1=1";
$params = [];

if ($status) {
    $sql .= " AND r.status = ?";
    $params[] = $status;
}
if ($category) {
    $sql .= " AND r.category = ?";
    $params[] = $category;
}
if ($for_user) {
    $sql .= " AND r.user_id = ?";
    $params[] = $for_user;
}

$sql .= " ORDER BY r.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

// Cast numeric fields to correct types
foreach ($reports as &$r) {
    $r['id'] = (int)$r['id'];
    $r['user_id'] = (int)$r['user_id'];
    $r['lat'] = (float)$r['lat'];
    $r['lng'] = (float)$r['lng'];
}

echo json_encode(['success' => true, 'reports' => $reports]);
?>
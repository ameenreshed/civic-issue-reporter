<?php
session_start();
require_once '../db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['category'], $input['photo'], $input['lat'], $input['lng'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$category = trim($input['category']);
$description = isset($input['description']) ? trim($input['description']) : '';
$photoBase64 = $input['photo'];
$lat = floatval($input['lat']);
$lng = floatval($input['lng']);
$user_id = $_SESSION['user_id'];

if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
    echo json_encode(['success' => false, 'message' => 'Invalid coordinates']);
    exit;
}

$allowed = ['pothole', 'garbage', 'streetlight', 'waterlogging', 'other', 'vegetation', 'vehicle'];
if (!in_array($category, $allowed)) {
    echo json_encode(['success' => false, 'message' => 'Invalid category']);
    exit;
}

// Decode base64 image
$photoData = $photoBase64;
if (preg_match('/^data:image\/(\w+);base64,(.*)$/', $photoBase64, $matches)) {
    $ext = $matches[1];
    $photoData = base64_decode($matches[2]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid photo format']);
    exit;
}

$allowed_ext = ['jpeg', 'jpg', 'png', 'gif', 'webp'];
if (!in_array($ext, $allowed_ext)) {
    echo json_encode(['success' => false, 'message' => 'Only image files are allowed']);
    exit;
}

// Use absolute path to ensure uploads folder is at project root
$project_root = dirname(dirname(__DIR__)); // from server/api/ -> project root
$upload_dir = $project_root . '/uploads/';

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}
// Ensure writable
chmod($upload_dir, 0777);

$filename = uniqid('report_') . '.' . $ext;
$filepath = $upload_dir . $filename;

if (file_put_contents($filepath, $photoData) === false) {
    error_log("Failed to save image: " . $filepath);
    echo json_encode(['success' => false, 'message' => 'Failed to save photo']);
    exit;
}

$photo_path = 'uploads/' . $filename; // relative path for frontend

$stmt = $pdo->prepare("INSERT INTO reports (user_id, category, description, photo_path, lat, lng) VALUES (?, ?, ?, ?, ?, ?)");
if (!$stmt->execute([$user_id, $category, $description, $photo_path, $lat, $lng])) {
    error_log("Failed to insert report: " . implode(', ', $stmt->errorInfo()));
    echo json_encode(['success' => false, 'message' => 'Failed to insert report']);
    exit;
}

$report_id = $pdo->lastInsertId();

$stmt = $pdo->prepare("INSERT INTO report_history (report_id, status, note) VALUES (?, 'pending', 'Report created')");
$stmt->execute([$report_id]);

echo json_encode(['success' => true, 'message' => 'Report submitted successfully']);
?>
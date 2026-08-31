<?php
session_start();
require_once '../db.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['token'], $input['new_password'], $input['confirm_password'])) {
    echo json_encode(['success' => false, 'message' => 'Missing fields']);
    exit;
}

$token = $input['token'];
$new_password = $input['new_password'];
$confirm_password = $input['confirm_password'];

if ($new_password !== $confirm_password) {
    echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
    exit;
}

$stmt = $pdo->prepare("SELECT pr.user_id, u.email FROM password_resets pr JOIN users u ON pr.user_id = u.id WHERE pr.token = ? AND pr.expires_at > NOW()");
$stmt->execute([$token]);
$reset = $stmt->fetch();

if (!$reset) {
    echo json_encode(['success' => false, 'message' => 'Invalid or expired reset token']);
    exit;
}

$hash = password_hash($new_password, PASSWORD_DEFAULT);
$pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([$hash, $reset['user_id']]);
$pdo->prepare("DELETE FROM password_resets WHERE token = ?")->execute([$token]);

echo json_encode(['success' => true, 'message' => 'Password reset successfully.']);
?>
<?php
session_start();
require_once '../db.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['name'], $input['email'], $input['password'], $input['confirm_password'])) {
    echo json_encode(['success' => false, 'message' => 'Missing fields']);
    exit;
}

if ($input['password'] !== $input['confirm_password']) {
    echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
    exit;
}

$name = trim($input['name']);
$email = strtolower(trim($input['email']));
$password = $input['password'];

if (strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Email already registered']);
    exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)");
if ($stmt->execute([$name, $email, $hash])) {
    echo json_encode(['success' => true, 'message' => 'Registration successful']);
} else {
    echo json_encode(['success' => false, 'message' => 'Registration failed']);
}
?>
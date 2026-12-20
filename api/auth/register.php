<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$username   = trim($input['username'] ?? '');
$email      = trim($input['email'] ?? '');
$department = trim($input['department'] ?? '') ?: null;
$password   = $input['password'] ?? '';
$confirm    = $input['confirm_password'] ?? '';

if ($username === '' || $email === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Please fill in all required fields.']);
    exit;
}

if ($password !== $confirm) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Passwords do not match.']);
    exit;
}

if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Password must be at least 6 characters.']);
    exit;
}

$check = $pdo->prepare("SELECT user_id FROM users WHERE username = :u OR email = :e LIMIT 1");
$check->execute([':u' => $username, ':e' => $email]);

if ($check->fetch()) {
    http_response_code(409);
    echo json_encode(['success' => false, 'error' => 'Username or email is already registered.']);
    exit;
}

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("
    INSERT INTO users (username, email, password_hash, role, department)
    VALUES (:u, :e, :p, 'Employee', :dept)
");
$stmt->execute([
    ':u'    => $username,
    ':e'    => $email,
    ':p'    => $hashedPassword,
    ':dept' => $department,
]);

echo json_encode([
    'success' => true,
    'message' => 'Account created successfully! You can now log in.'
]);

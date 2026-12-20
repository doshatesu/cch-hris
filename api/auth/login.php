<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$identifier = trim($input['username'] ?? '');
$password   = $input['password'] ?? '';

if ($identifier === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Please enter both username/email and password.']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT user_id, personal_id, username, email, password_hash, role, department, is_active
    FROM users
    WHERE username = :id OR email = :id
    LIMIT 1
");
$stmt->execute([':id' => $identifier]);
$user = $stmt->fetch();

if (!$user || !$user['is_active'] || !password_verify($password, $user['password_hash'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Invalid username or password.']);
    exit;
}

session_regenerate_id(true);

$_SESSION['user_id']     = (int) $user['user_id'];
$_SESSION['personal_id'] = $user['personal_id'] ? (int) $user['personal_id'] : null;
$_SESSION['username']    = $user['username'];
$_SESSION['role']        = $user['role'];
$_SESSION['department']  = $user['department'];

$pdo->prepare("UPDATE users SET last_login = NOW() WHERE user_id = :id")
    ->execute([':id' => $user['user_id']]);

echo json_encode([
    'success' => true,
    'user'    => [
        'user_id'     => $_SESSION['user_id'],
        'personal_id' => $_SESSION['personal_id'],
        'username'    => $_SESSION['username'],
        'role'        => $_SESSION['role'],
        'department'  => $_SESSION['department']
    ]
]);

<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error'   => 'Not logged in'
    ]);
    exit;
}

$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT
        u.user_id,
        u.personal_id,
        u.username,
        u.email,
        u.role,
        u.department,
        u.is_active,
        p.first_name,
        p.middle_name,
        p.last_name,
        p.name_extension,
        p.agency_employee_no
    FROM users u
    LEFT JOIN personal_info p ON u.personal_id = p.personal_id
    WHERE u.user_id = :uid
    LIMIT 1
");
$stmt->execute([':uid' => $userId]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'error'   => 'User not found'
    ]);
    exit;
}

// Build full name if personal_info is filled out, otherwise fall back to username
$fullName = trim(implode(' ', array_filter([
    $user['first_name'] ?? '',
    $user['middle_name'] ?? '',
    $user['last_name'] ?? '',
    $user['name_extension'] ?? ''
])));

echo json_encode([
    'success' => true,
    'user'    => [
        'user_id'            => (int) $user['user_id'],
        'personal_id'        => $user['personal_id'] ? (int) $user['personal_id'] : null,
        'username'           => $user['username'],
        'full_name'          => $fullName !== '' ? $fullName : $user['username'],
        'role'               => $user['role'] ?: 'Employee',
        'department'         => $user['department'] ?: 'Unassigned Department',
        'agency_employee_no' => $user['agency_employee_no'] ?: 'No Employee ID yet',
        'is_active'          => (bool) $user['is_active']
    ]
]);

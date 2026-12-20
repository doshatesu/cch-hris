<?php
// C:\laragon\www\cch-hris\api\pds\status.php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$personalId = isset($_SESSION['personal_id']) ? (int) $_SESSION['personal_id'] : null;

$status = [
    'personal_info'             => false,
    'family_background'         => false,
    'educational_background'    => false,
    'civil_service_eligibility' => false,
    'work_experience'           => false,
    'learning_development'      => false,
    'voluntary_work'            => false,
    'other_information'         => false,
];

if ($personalId) {
    $tableMap = [
        'personal_info'             => 'personal_info',
        'family_background'         => 'family_background',
        'educational_background'    => 'educational_background',
        'civil_service_eligibility' => 'civil_service_eligibility',
        'work_experience'           => 'work_experience',
        'learning_development'      => 'learning_and_development',
        'voluntary_work'            => 'voluntary_work',
        'other_information'         => 'other_information',
    ];

    foreach ($tableMap as $key => $table) {
        try {
            $stmt = $pdo->prepare("SELECT 1 FROM `$table` WHERE personal_id = :pid LIMIT 1");
            $stmt->execute([':pid' => $personalId]);
            $status[$key] = (bool) $stmt->fetchColumn();
        } catch (PDOException $e) {
            // Leave as false if a table/column is missing or not yet set up
            $status[$key] = false;
        }
    }
}

echo json_encode([
    'success' => true,
    'status'  => $status
]);

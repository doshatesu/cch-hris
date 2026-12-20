<?php
// C:\laragon\www\cch-hris\api\forms\pass_slip.php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$personalId = isset($_SESSION['personal_id']) ? (int) $_SESSION['personal_id'] : null;

if (!$personalId) {
    echo json_encode(['success' => false, 'error' => 'Please complete your Personal Information in PDS first.']);
    exit;
}

// GET: return auto-filled employee info + user's previous pass slips
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $pStmt = $pdo->prepare("SELECT first_name, middle_name, surname, name_extension FROM personal_info WHERE personal_id = :pid LIMIT 1");
    $pStmt->execute([':pid' => $personalId]);
    $p = $pStmt->fetch();

    $fullName = '';
    if ($p) {
        $fullName = trim(implode(' ', array_filter([
            $p['first_name'] ?? '',
            $p['middle_name'] ?? '',
            $p['surname'] ?? '',
            $p['name_extension'] ?? ''
        ])));
    }

    $psStmt = $pdo->prepare("SELECT * FROM pass_slips WHERE personal_id = :pid ORDER BY created_at DESC");
    $psStmt->execute([':pid' => $personalId]);

    echo json_encode([
        'success' => true,
        'employee' => [
            'full_name' => $fullName,
            'office'    => $_SESSION['department'] ?? '',
            'position'  => $_SESSION['position'] ?? '',
        ],
        'slips' => $psStmt->fetchAll() ?: []
    ]);
    exit;
}

// POST: save Pass Slip to pass_slips
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    $office       = trim($in['office'] ?? '');
    $position     = trim($in['position'] ?? '');
    $reason       = trim($in['reason'] ?? '');
    $timeOut      = trim($in['time_out'] ?? '');
    $arrival      = trim($in['arrival'] ?? '');
    $returnStatus = trim($in['return_status'] ?? 'Will Be Back');

    if ($office === '' || $position === '' || $reason === '' || $timeOut === '' || $returnStatus === '') {
        echo json_encode(['success' => false, 'error' => 'Please fill in all required fields.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO pass_slips (
                personal_id, position, office, reason, time_out, arrival, return_status
            ) VALUES (
                :pid, :position, :office, :reason, :time_out, :arrival, :return_status
            )
        ");

        $stmt->execute([
            ':pid'           => $personalId,
            ':position'      => $position,
            ':office'        => $office,
            ':reason'        => $reason,
            ':time_out'      => $timeOut,
            ':arrival'       => $arrival !== '' ? $arrival : null,
            ':return_status' => $returnStatus,
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Pass Slip submitted successfully.'
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);

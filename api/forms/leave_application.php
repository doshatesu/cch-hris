<?php
// C:\laragon\www\cch-hris\api\forms\leave_application.php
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

// GET: return auto-filled employee info + user's previous leave applications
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

    $lStmt = $pdo->prepare("SELECT * FROM leave_applications WHERE personal_id = :pid ORDER BY created_at DESC");
    $lStmt->execute([':pid' => $personalId]);

    echo json_encode([
        'success' => true,
        'employee' => [
            'full_name' => $fullName,
            'office'    => $_SESSION['department'] ?? '',
            'position'  => $_SESSION['position'] ?? '',
        ],
        'applications' => $lStmt->fetchAll() ?: []
    ]);
    exit;
}

// POST: save leave application directly to leave_applications
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    $office       = trim($in['office'] ?? '');
    $position     = trim($in['position'] ?? '');
    $dateOfFiling = trim($in['date_of_filing'] ?? date('Y-m-d'));
    $typeOfLeave  = trim($in['type_of_leave'] ?? '');
    $dateOfLeave  = trim($in['date_of_leave'] ?? '');

    if ($office === '' || $position === '' || $typeOfLeave === '' || $dateOfLeave === '') {
        echo json_encode(['success' => false, 'error' => 'Please fill in all required fields.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO leave_applications (
                personal_id, office, position, date_of_filing, type_of_leave, date_of_leave
            ) VALUES (
                :pid, :office, :position, :date_of_filing, :type_of_leave, :date_of_leave
            )
        ");

        $stmt->execute([
            ':pid'            => $personalId,
            ':office'         => $office,
            ':position'       => $position,
            ':date_of_filing' => $dateOfFiling,
            ':type_of_leave'  => $typeOfLeave,
            ':date_of_leave'  => $dateOfLeave,
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Leave application submitted successfully.'
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);

<?php
// C:\laragon\www\cch-hris\api\forms\compensatory_time_off.php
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

// GET: return auto-filled employee info + user's previous CTO requests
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

    $cStmt = $pdo->prepare("SELECT * FROM compensatory_time_off WHERE personal_id = :pid ORDER BY created_at DESC");
    $cStmt->execute([':pid' => $personalId]);

    echo json_encode([
        'success' => true,
        'employee' => [
            'full_name'    => $fullName,
            'dept_section' => $_SESSION['department'] ?? '',
            'position'     => $_SESSION['position'] ?? '',
        ],
        'requests' => $cStmt->fetchAll() ?: []
    ]);
    exit;
}

// POST: save CTO application to compensatory_time_off
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    $deptSection  = trim($in['dept_section'] ?? '');
    $position     = trim($in['position'] ?? '');
    $dateOfDuty   = trim($in['date_of_duty'] ?? '');
    $changeToDate = trim($in['change_to_date'] ?? '');
    $noOfHours    = trim($in['no_of_hours'] ?? '');

    if ($deptSection === '' || $position === '' || $dateOfDuty === '' || $changeToDate === '' || $noOfHours === '') {
        echo json_encode(['success' => false, 'error' => 'Please fill in all required fields.']);
        exit;
    }

    if (!is_numeric($noOfHours) || (float) $noOfHours <= 0) {
        echo json_encode(['success' => false, 'error' => 'No. of Hours must be a valid positive number.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO compensatory_time_off (
                personal_id, dept_section, position, date_of_duty, change_to_date, no_of_hours
            ) VALUES (
                :pid, :dept_section, :position, :date_of_duty, :change_to_date, :no_of_hours
            )
        ");

        $stmt->execute([
            ':pid'            => $personalId,
            ':dept_section'   => $deptSection,
            ':position'       => $position,
            ':date_of_duty'   => $dateOfDuty,
            ':change_to_date' => $changeToDate,
            ':no_of_hours'    => (float) $noOfHours,
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Compensatory Time Off application submitted successfully.'
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);

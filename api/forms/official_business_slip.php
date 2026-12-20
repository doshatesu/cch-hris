<?php
// C:\laragon\www\cch-hris\api\forms\official_business_slip.php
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

// GET: return auto-filled employee info + user's previous OB slips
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

    $obStmt = $pdo->prepare("SELECT * FROM official_business_slips WHERE personal_id = :pid ORDER BY created_at DESC");
    $obStmt->execute([':pid' => $personalId]);

    echo json_encode([
        'success' => true,
        'employee' => [
            'full_name'    => $fullName,
            'dept_section' => $_SESSION['department'] ?? '',
            'position'     => $_SESSION['position'] ?? '',
        ],
        'slips' => $obStmt->fetchAll() ?: []
    ]);
    exit;
}

// POST: save Official Business Slip to official_business_slips
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    $deptSection = trim($in['dept_section'] ?? '');
    $position    = trim($in['position'] ?? '');
    $purpose     = trim($in['purpose'] ?? '');
    $timeIn      = trim($in['time_in'] ?? '');
    $timeOut     = trim($in['time_out'] ?? '');
    $willBeBack  = trim($in['will_be_back'] ?? 'Yes');

    if ($deptSection === '' || $position === '' || $purpose === '' || $timeIn === '' || $timeOut === '') {
        echo json_encode(['success' => false, 'error' => 'Please fill in all required fields.']);
        exit;
    }

    // Match ENUM('Yes','No') exactly
    $willBeBack = (strtolower($willBeBack) === 'no') ? 'No' : 'Yes';

    try {
        $stmt = $pdo->prepare("
            INSERT INTO official_business_slips (
                personal_id, position, dept_section, purpose, time_in, time_out, will_be_back
            ) VALUES (
                :pid, :position, :dept_section, :purpose, :time_in, :time_out, :will_be_back
            )
        ");

        $stmt->execute([
            ':pid'          => $personalId,
            ':position'     => $position,
            ':dept_section' => $deptSection,
            ':purpose'      => $purpose,
            ':time_in'      => $timeIn,
            ':time_out'     => $timeOut,
            ':will_be_back' => $willBeBack,
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Official Business Slip submitted successfully.'
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);

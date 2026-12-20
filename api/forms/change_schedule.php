<?php
// C:\laragon\www\cch-hris\api\forms\change_schedule.php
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

// GET: return auto-filled employee info + user's previous change schedule requests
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

    $csStmt = $pdo->prepare("SELECT * FROM change_schedule_requests WHERE personal_id = :pid ORDER BY created_at DESC");
    $csStmt->execute([':pid' => $personalId]);

    echo json_encode([
        'success' => true,
        'employee' => [
            'full_name'  => $fullName,
            'department' => $_SESSION['department'] ?? '',
            'position'   => $_SESSION['position'] ?? '',
        ],
        'requests' => $csStmt->fetchAll() ?: []
    ]);
    exit;
}

// POST: save Change Schedule request to change_schedule_requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    $department   = trim($in['department'] ?? '');
    $position     = trim($in['position'] ?? '');
    $dateOfChange = trim($in['date_of_change'] ?? '');
    $timeFrom     = trim($in['time_from'] ?? '');
    $timeTo       = trim($in['time_to'] ?? '');
    $totalHours   = trim($in['total_hours'] ?? '');

    if ($department === '' || $position === '' || $dateOfChange === '' || $timeFrom === '' || $timeTo === '' || $totalHours === '') {
        echo json_encode(['success' => false, 'error' => 'Please fill in all required fields.']);
        exit;
    }

    if (!is_numeric($totalHours) || (float) $totalHours <= 0) {
        echo json_encode(['success' => false, 'error' => 'Total Hours must be a valid positive number.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO change_schedule_requests (
                personal_id, position, department, date_of_change, time_from, time_to, total_hours
            ) VALUES (
                :pid, :position, :department, :date_of_change, :time_from, :time_to, :total_hours
            )
        ");

        $stmt->execute([
            ':pid'            => $personalId,
            ':position'       => $position,
            ':department'     => $department,
            ':date_of_change' => $dateOfChange,
            ':time_from'      => $timeFrom,
            ':time_to'        => $timeTo,
            ':total_hours'    => (float) $totalHours,
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Change Schedule request submitted successfully.'
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);

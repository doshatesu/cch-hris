<?php
// C:\laragon\www\cch-hris\api\pds\work_experience.php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$personalId = isset($_SESSION['personal_id']) ? (int) $_SESSION['personal_id'] : null;

if (!$personalId) {
    echo json_encode(['success' => false, 'error' => 'Please save Personal Information first.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare("
        SELECT * FROM work_experience
        WHERE personal_id = :pid
        ORDER BY date_started DESC
    ");
    $stmt->execute([':pid' => $personalId]);
    $rows = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'data'    => $rows
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $entries = $in['entries'] ?? [];

    try {
        $pdo->beginTransaction();

        $pdo->prepare("DELETE FROM work_experience WHERE personal_id = :pid")
            ->execute([':pid' => $personalId]);

        $ins = $pdo->prepare("
            INSERT INTO work_experience (
                personal_id, date_started, date_finished, position_title,
                department, monthly_salary, salary_grade, step_increment,
                status_of_appointment, govt_service
            ) VALUES (
                :pid, :date_started, :date_finished, :position_title,
                :department, :monthly_salary, :salary_grade, :step_increment,
                :status_of_appointment, :govt_service
            )
        ");

        foreach ($entries as $e) {
            $position = trim($e['position_title'] ?? '');
            $dept     = trim($e['department'] ?? '');
            $started  = trim($e['date_started'] ?? '');

            if ($position === '' && $dept === '') continue;

            // Format "00-0" into salary_grade and step_increment
            $gradeRaw = trim($e['salary_grade'] ?? '');
            $stepRaw  = trim($e['step_increment'] ?? '');
            if ($stepRaw === '' && strpos($gradeRaw, '-') !== false) {
                [$gradeRaw, $stepRaw] = array_map('trim', explode('-', $gradeRaw, 2));
            }

            // Ensure ENUM 'Y' or 'N'
            $govt = strtoupper(trim($e['govt_service'] ?? 'N'));
            $govt = ($govt === 'Y' || $govt === 'YES') ? 'Y' : 'N';

            $salary = trim($e['monthly_salary'] ?? '');
            $salaryVal = ($salary !== '' && is_numeric($salary)) ? (float) $salary : null;

            $ins->execute([
                ':pid'                   => $personalId,
                ':date_started'          => $started ?: date('Y-m-d'),
                ':date_finished'         => trim($e['date_finished'] ?? '') ?: null,
                ':position_title'        => $position,
                ':department'            => $dept,
                ':monthly_salary'        => $salaryVal,
                ':salary_grade'          => $gradeRaw !== '' ? $gradeRaw : null,
                ':step_increment'        => $stepRaw !== '' ? $stepRaw : null,
                ':status_of_appointment' => trim($e['status_of_appointment'] ?? '') ?: 'Regular',
                ':govt_service'          => $govt,
            ]);
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Work Experience saved successfully.']);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);

<?php
// C:\laragon\www\cch-hris\api\pds\educational_background.php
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
    $stmt = $pdo->prepare("SELECT * FROM educational_background WHERE personal_id = :pid");
    $stmt->execute([':pid' => $personalId]);
    $rows = $stmt->fetchAll();

    // Map DB columns to the keys expected by pds-education.js
    $data = array_map(function ($r) {
        return [
            'level'               => $r['education_level'],
            'school_name'         => $r['school_name'],
            'degree_course'       => $r['course'],
            'period_from'         => $r['date_started'],
            'period_to'           => $r['date_graduated'],
            'year_graduated'      => $r['date_graduated'],
            'highest_level_units' => $r['highest_level'],
            'honors_received'     => $r['scholarship'],
        ];
    }, $rows);

    echo json_encode(['success' => true, 'data' => $data]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $entries = $in['entries'] ?? [];

    try {
        $pdo->beginTransaction();

        $pdo->prepare("DELETE FROM educational_background WHERE personal_id = :pid")
            ->execute([':pid' => $personalId]);

        $ins = $pdo->prepare("
            INSERT INTO educational_background (
                personal_id, education_level, school_name, course,
                date_started, date_graduated, highest_level, scholarship
            ) VALUES (
                :pid, :education_level, :school_name, :course,
                :date_started, :date_graduated, :highest_level, :scholarship
            )
        ");

        foreach ($entries as $e) {
            $school = trim($e['school_name'] ?? '');
            if ($school === '') continue;

            // Use year_graduated if filled, otherwise fall back to period_to
            $dateGrad = trim($e['year_graduated'] ?? '') ?: (trim($e['period_to'] ?? '') ?: null);

            $ins->execute([
                ':pid'             => $personalId,
                ':education_level' => trim($e['level'] ?? ''),
                ':school_name'     => $school,
                ':course'          => trim($e['degree_course'] ?? '') ?: null,
                ':date_started'    => trim($e['period_from'] ?? '') ?: null,
                ':date_graduated'  => $dateGrad,
                ':highest_level'   => trim($e['highest_level_units'] ?? '') ?: null,
                ':scholarship'     => trim($e['honors_received'] ?? '') ?: null,
            ]);
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Educational Background saved successfully.']);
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

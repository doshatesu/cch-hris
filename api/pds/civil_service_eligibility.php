<?php
// C:\laragon\www\cch-hris\api\pds\civil_service_eligibility.php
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
    $stmt = $pdo->prepare("SELECT * FROM civil_service_eligibility WHERE personal_id = :pid");
    $stmt->execute([':pid' => $personalId]);
    $rows = $stmt->fetchAll();

    // Map DB columns to the keys expected by pds-eligibility.js
    $data = array_map(function ($r) {
        return [
            'career_service'   => $r['career_service'],
            'rating'           => $r['rating'],
            'date_of_exam'     => $r['date_of_examination'],
            'place_of_exam'    => $r['place_of_examination'],
            'license_no'       => $r['license_number'],
            'license_validity' => $r['date_of_validity'],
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

        $pdo->prepare("DELETE FROM civil_service_eligibility WHERE personal_id = :pid")
            ->execute([':pid' => $personalId]);

        $ins = $pdo->prepare("
            INSERT INTO civil_service_eligibility (
                personal_id, career_service, rating, date_of_examination,
                place_of_examination, license_number, date_of_validity
            ) VALUES (
                :pid, :career_service, :rating, :date_of_examination,
                :place_of_examination, :license_number, :date_of_validity
            )
        ");

        foreach ($entries as $e) {
            $service = trim($e['career_service'] ?? '');
            if ($service === '') continue;

            $ins->execute([
                ':pid'                  => $personalId,
                ':career_service'       => $service,
                ':rating'               => trim($e['rating'] ?? '') ?: null,
                ':date_of_examination'  => trim($e['date_of_exam'] ?? '') ?: null,
                ':place_of_examination' => trim($e['place_of_exam'] ?? '') ?: null,
                ':license_number'       => trim($e['license_no'] ?? '') ?: null,
                ':date_of_validity'     => trim($e['license_validity'] ?? '') ?: null,
            ]);
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Civil Service Eligibility saved successfully.']);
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

<?php
// C:\laragon\www\cch-hris\api\pds\voluntary_work.php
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

// Match your exact column name #3 if different (e.g., organization_name_address or organization_name)
$orgCol = 'organization_name_address';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare("
        SELECT * FROM voluntary_work
        WHERE personal_id = :pid
        ORDER BY date_started DESC
    ");
    $stmt->execute([':pid' => $personalId]);
    $rows = $stmt->fetchAll();

    $data = array_map(function ($r) use ($orgCol) {
        $combined = $r[$orgCol] ?? '';
        $parts = explode(' | ', $combined, 2);
        return [
            'organization_name'    => trim($parts[0] ?? ''),
            'organization_address' => trim($parts[1] ?? ''),
            'date_started'         => $r['date_started'],
            'date_finished'        => $r['date_finished'],
            'number_of_hours'      => $r['number_of_hours'],
            'nature_of_work'       => $r['nature_of_work'],
        ];
    }, $rows);

    echo json_encode([
        'success' => true,
        'data'    => $data
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $entries = $in['entries'] ?? [];

    try {
        $pdo->beginTransaction();

        $pdo->prepare("DELETE FROM voluntary_work WHERE personal_id = :pid")
            ->execute([':pid' => $personalId]);

        $ins = $pdo->prepare("
            INSERT INTO voluntary_work (
                personal_id, $orgCol, date_started, date_finished,
                number_of_hours, nature_of_work
            ) VALUES (
                :pid, :org_combined, :date_started, :date_finished,
                :number_of_hours, :nature_of_work
            )
        ");

        foreach ($entries as $e) {
            $name    = trim($e['organization_name'] ?? '');
            $address = trim($e['organization_address'] ?? '');
            if ($name === '' && $address === '') continue;

            $combined = $address !== '' ? "$name | $address" : $name;

            $hoursRaw = trim($e['number_of_hours'] ?? '');
            $hoursVal = ($hoursRaw !== '' && is_numeric($hoursRaw)) ? (float) $hoursRaw : null;

            $started  = trim($e['date_started'] ?? '') ?: date('Y-m-d');
            $finished = trim($e['date_finished'] ?? '') ?: null;

            $ins->execute([
                ':pid'             => $personalId,
                ':org_combined'    => $combined,
                ':date_started'    => $started,
                ':date_finished'   => $finished,
                ':number_of_hours' => $hoursVal,
                ':nature_of_work'  => trim($e['nature_of_work'] ?? '') ?: null,
            ]);
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Voluntary Work saved successfully.']);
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

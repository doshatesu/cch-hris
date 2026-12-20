<?php
// C:\laragon\www\cch-hris\api\pds\learning_development.php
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
        SELECT * FROM learning_and_development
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

        $pdo->prepare("DELETE FROM learning_and_development WHERE personal_id = :pid")
            ->execute([':pid' => $personalId]);

        $ins = $pdo->prepare("
            INSERT INTO learning_and_development (
                personal_id, title_of_learning_and_development, date_started, date_finished,
                number_of_hours, type_of_ld, sponsored_by
            ) VALUES (
                :pid, :title_of_learning, :date_started, :date_finished,
                :number_of_hours, :type_of_ld, :sponsored_by
            )
        ");

        foreach ($entries as $e) {
            $title = trim($e['title_of_learning'] ?? '');
            if ($title === '') continue;

            $hoursRaw = trim($e['number_of_hours'] ?? '');
            $hoursVal = ($hoursRaw !== '' && is_numeric($hoursRaw)) ? (float) $hoursRaw : null;

            $started  = trim($e['date_started'] ?? '') ?: date('Y-m-d');
            $finished = trim($e['date_finished'] ?? '') ?: $started;

            $ins->execute([
                ':pid'               => $personalId,
                ':title_of_learning' => $title,
                ':date_started'      => $started,
                ':date_finished'     => $finished,
                ':number_of_hours'   => $hoursVal,
                ':type_of_ld'        => trim($e['type_of_ld'] ?? '') ?: null,
                ':sponsored_by'      => trim($e['sponsored_by'] ?? '') ?: null,
            ]);
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Learning & Development saved successfully.']);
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

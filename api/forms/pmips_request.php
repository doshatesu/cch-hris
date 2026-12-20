<?php
// C:\laragon\www\cch-hris\api\forms\pmips_request.php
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

// GET: return user's previous PMIPS requests
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare("SELECT * FROM pmips_entry_requests WHERE personal_id = :pid ORDER BY created_at DESC");
    $stmt->execute([':pid' => $personalId]);

    echo json_encode([
        'success'  => true,
        'requests' => $stmt->fetchAll() ?: []
    ]);
    exit;
}

// POST: save a PMIPS cancellation/revision request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    $entryCategory    = trim($in['entry_category'] ?? '');
    $entryDate        = trim($in['entry_date'] ?? '');
    $entryTime        = trim($in['entry_time'] ?? '');
    $revisionOrCancel = trim($in['revision_or_cancel'] ?? '');
    $reason           = trim($in['reason'] ?? '');

    if ($entryCategory === '' || $entryDate === '' || $revisionOrCancel === '' || $reason === '') {
        echo json_encode(['success' => false, 'error' => 'Please fill in all required fields.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO pmips_entry_requests (
                personal_id, entry_category, entry_date, entry_time, revision_or_cancel, reason
            ) VALUES (
                :pid, :entry_category, :entry_date, :entry_time, :revision_or_cancel, :reason
            )
        ");

        $stmt->execute([
            ':pid'                => $personalId,
            ':entry_category'     => $entryCategory,
            ':entry_date'         => $entryDate,
            ':entry_time'         => $entryTime !== '' ? $entryTime : null,
            ':revision_or_cancel' => $revisionOrCancel,
            ':reason'             => $reason,
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'PMIPS request (' . $entryCategory . ') submitted successfully.'
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);

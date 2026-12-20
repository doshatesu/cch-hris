<?php
// C:\laragon\www\cch-hris\api\pds\other_information.php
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

// Match these 3 strings EXACTLY to the ENUM values in other_information.information_type
$typeMap = [
    'skills'      => 'Special Skills and Hobbies',
    'recognition' => 'Non-Academic Distinctions/Recognition',
    'membership'  => 'Membership in Association/Organization',
];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // 1. Load other_information (skills, recognition, membership)
    $oStmt = $pdo->prepare("
        SELECT information_type, information_description
        FROM other_information
        WHERE personal_id = :pid
        ORDER BY other_info_id ASC
    ");
    $oStmt->execute([':pid' => $personalId]);

    $skills = [];
    $recognitions = [];
    $memberships = [];

    foreach ($oStmt->fetchAll() as $row) {
        $type = trim($row['information_type'] ?? '');
        $desc = trim($row['information_description'] ?? '');
        if ($type === $typeMap['skills']) {
            $skills[] = $desc;
        } elseif ($type === $typeMap['recognition']) {
            $recognitions[] = $desc;
        } elseif ($type === $typeMap['membership']) {
            $memberships[] = $desc;
        }
    }

    // 2. Load questions (YES/NO questionnaire)
    $qStmt = $pdo->prepare("
        SELECT question_number, question, answer, details, date_filed, case_status
        FROM questions
        WHERE personal_id = :pid
        ORDER BY question_id ASC
    ");
    $qStmt->execute([':pid' => $personalId]);
    $questions = $qStmt->fetchAll() ?: [];

    // 3. Load employee_references
    $rStmt = $pdo->prepare("
        SELECT name, office_residential_address, contact
        FROM employee_references
        WHERE personal_id = :pid
        ORDER BY reference_id ASC
    ");
    $rStmt->execute([':pid' => $personalId]);
    $references = $rStmt->fetchAll() ?: [];

    echo json_encode([
        'success'      => true,
        'skills'       => $skills,
        'recognitions' => $recognitions,
        'memberships'  => $memberships,
        'questions'    => $questions,
        'references'   => $references,
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];

    $skills       = $in['skills'] ?? [];
    $recognitions = $in['recognitions'] ?? [];
    $memberships  = $in['memberships'] ?? [];
    $questions    = $in['questions'] ?? [];
    $references   = $in['references'] ?? [];

    try {
        $pdo->beginTransaction();

        // 1. Replace other_information rows
        $pdo->prepare("DELETE FROM other_information WHERE personal_id = :pid")
            ->execute([':pid' => $personalId]);

        $insOther = $pdo->prepare("
            INSERT INTO other_information (personal_id, information_type, information_description)
            VALUES (:pid, :type, :desc)
        ");

        $insertList = function (array $items, string $enumType) use ($insOther, $personalId) {
            foreach ($items as $item) {
                $val = trim((string) $item);
                if ($val === '') continue;
                $insOther->execute([
                    ':pid'  => $personalId,
                    ':type' => $enumType,
                    ':desc' => $val,
                ]);
            }
        };

        $insertList($skills, $typeMap['skills']);
        $insertList($recognitions, $typeMap['recognition']);
        $insertList($memberships, $typeMap['membership']);

        // 2. Replace questions rows
        $pdo->prepare("DELETE FROM questions WHERE personal_id = :pid")
            ->execute([':pid' => $personalId]);

        $insQ = $pdo->prepare("
            INSERT INTO questions (
                personal_id, question_number, question, answer, details, date_filed, case_status
            ) VALUES (
                :pid, :q_num, :question, :answer, :details, :date_filed, :case_status
            )
        ");

        foreach ($questions as $q) {
            $qNum   = trim($q['question_number'] ?? '');
            $qText  = trim($q['question'] ?? '');
            $answer = strtoupper(trim($q['answer'] ?? 'NO'));
            $answer = ($answer === 'YES') ? 'YES' : 'NO';

            if ($qNum === '' && $qText === '') continue;

            $insQ->execute([
                ':pid'         => $personalId,
                ':q_num'       => $qNum,
                ':question'    => $qText,
                ':answer'      => $answer,
                ':details'     => trim($q['details'] ?? '') ?: null,
                ':date_filed'  => trim($q['date_filed'] ?? '') ?: null,
                ':case_status' => trim($q['case_status'] ?? '') ?: null,
            ]);
        }

        // 3. Replace employee_references rows
        $pdo->prepare("DELETE FROM employee_references WHERE personal_id = :pid")
            ->execute([':pid' => $personalId]);

        $insRef = $pdo->prepare("
            INSERT INTO employee_references (
                personal_id, name, office_residential_address, contact
            ) VALUES (
                :pid, :name, :address, :contact
            )
        ");

        foreach ($references as $ref) {
            $name    = trim($ref['name'] ?? '');
            $address = trim($ref['office_residential_address'] ?? '');
            $contact = trim($ref['contact'] ?? '');

            if ($name === '' && $address === '' && $contact === '') continue;

            $insRef->execute([
                ':pid'     => $personalId,
                ':name'    => $name,
                ':address' => $address,
                ':contact' => $contact,
            ]);
        }

        $pdo->commit();
        echo json_encode([
            'success' => true,
            'message' => 'Other Information, Questions, and References saved successfully.'
        ]);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error'   => 'Database error: ' . $e->getMessage()
        ]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);

<?php
// C:\laragon\www\cch-hris\api\pds\personal_info.php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$userId     = (int) $_SESSION['user_id'];
$personalId = isset($_SESSION['personal_id']) ? (int) $_SESSION['personal_id'] : null;

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (!$personalId) {
        echo json_encode(['success' => true, 'data' => null]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM personal_info WHERE personal_id = :pid LIMIT 1");
    $stmt->execute([':pid' => $personalId]);
    $row = $stmt->fetch();

    echo json_encode(['success' => true, 'data' => $row ?: null]);
    exit;
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];

    $firstName = trim($input['first_name'] ?? '');
    $lastName  = trim($input['last_name'] ?? '');

    if ($firstName === '' || $lastName === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'First name and last name are required.']);
        exit;
    }

    $fields = [
        ':first_name'          => $firstName,
        ':middle_name'         => trim($input['middle_name'] ?? '') ?: null,
        ':last_name'           => $lastName,
        ':name_extension'      => trim($input['name_extension'] ?? '') ?: null,
        ':date_of_birth'       => trim($input['date_of_birth'] ?? '') ?: null,
        ':place_of_birth'      => trim($input['place_of_birth'] ?? '') ?: null,
        ':height_m'            => trim($input['height_m'] ?? '') ?: null,
        ':weight_kg'           => trim($input['weight_kg'] ?? '') ?: null,
        ':blood_type'          => trim($input['blood_type'] ?? '') ?: null,
        ':sex_at_birth'        => trim($input['sex_at_birth'] ?? '') ?: null,
        ':civil_status'        => trim($input['civil_status'] ?? '') ?: null,
        ':philhealth_no'       => trim($input['philhealth_no'] ?? '') ?: null,
        ':philsys_no'          => trim($input['philsys_no'] ?? '') ?: null,
        ':tin_no'              => trim($input['tin_no'] ?? '') ?: null,
        ':agency_employee_no'  => trim($input['agency_employee_no'] ?? '') ?: null,
        ':umid_id_no'          => trim($input['umid_id_no'] ?? '') ?: null,
        ':pagibig_id_no'       => trim($input['pagibig_id_no'] ?? '') ?: null,
        ':citizenship'         => trim($input['citizenship'] ?? 'Filipino'),
        ':residential_address' => trim($input['residential_address'] ?? '') ?: null,
        ':permanent_address'   => trim($input['permanent_address'] ?? '') ?: null,
        ':telephone_no'        => trim($input['telephone_no'] ?? '') ?: null,
        ':mobile_no'           => trim($input['mobile_no'] ?? '') ?: null,
        ':email_address'       => trim($input['email_address'] ?? '') ?: null,
    ];

    try {
        if ($personalId) {
            $fields[':pid'] = $personalId;
            $stmt = $pdo->prepare("
                UPDATE personal_info SET
                    first_name = :first_name,
                    middle_name = :middle_name,
                    last_name = :last_name,
                    name_extension = :name_extension,
                    date_of_birth = :date_of_birth,
                    place_of_birth = :place_of_birth,
                    height = :height_m,
                    weight = :weight_kg,
                    blood_type = :blood_type,
                    sex_at_birth = :sex_at_birth,
                    civil_status = :civil_status,
                    philhealth_no = :philhealth_no,
                    philsys_card_no = :philsys_no,
                    tin_no = :tin_no,
                    agency_employee_no = :agency_employee_no,
                    umid_id_no = :umid_id_no,
                    pagibig_id_no = :pagibig_id_no,
                    citizenship = :citizenship,
                    residential_address = :residential_address,
                    permanent_address = :permanent_address,
                    telephone_no = :telephone_no,
                    mobile_no = :mobile_no,
                    email_address = :email_address
                WHERE personal_id = :pid
            ");
            $stmt->execute($fields);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO personal_info (
                    first_name, middle_name, last_name, name_extension,
                    date_of_birth, place_of_birth, height, weight,
                    blood_type, sex_at_birth, civil_status,
                    philhealth_no, philsys_card_no, tin_no, agency_employee_no,
                    umid_id_no, pagibig_id_no, citizenship,
                    residential_address, permanent_address,
                    telephone_no, mobile_no, email_address
                ) VALUES (
                    :first_name, :middle_name, :last_name, :name_extension,
                    :date_of_birth, :place_of_birth, :height_m, :weight_kg,
                    :blood_type, :sex_at_birth, :civil_status,
                    :philhealth_no, :philsys_no, :tin_no, :agency_employee_no,
                    :umid_id_no, :pagibig_id_no, :citizenship,
                    :residential_address, :permanent_address,
                    :telephone_no, :mobile_no, :email_address
                )
            ");
            $stmt->execute($fields);
            $personalId = (int) $pdo->lastInsertId();

            $_SESSION['personal_id'] = $personalId;
            $pdo->prepare("UPDATE users SET personal_id = :pid WHERE user_id = :uid")
                ->execute([':pid' => $personalId, ':uid' => $userId]);
        }

        echo json_encode([
            'success'     => true,
            'personal_id' => $personalId,
            'message'     => 'Personal Information saved successfully.'
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);

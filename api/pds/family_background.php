<?php
// C:\laragon\www\cch-hris\api\pds\family_background.php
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
    $stmt = $pdo->prepare("SELECT * FROM family_background WHERE personal_id = :pid");
    $stmt->execute([':pid' => $personalId]);
    $rows = $stmt->fetchAll();

    $family = [];
    $familyIds = [];

    foreach ($rows as $r) {
        $familyIds[] = (int) $r['family_id'];
        $rel = strtolower(trim($r['relationship'] ?? ''));

        if ($rel === 'spouse') {
            $family['spouse_surname']        = $r['last_name'];
            $family['spouse_first_name']     = $r['first_name'];
            $family['spouse_middle_name']    = $r['middle_name'];
            $family['spouse_name_extension'] = $r['name_extension'];
            $family['spouse_occupation']     = $r['occupation'];
            $family['spouse_employer']       = $r['employer_business_name'];
            $family['spouse_business_addr']  = $r['business_address'];
            $family['spouse_contact_no']     = $r['telephone_no'];
        } elseif ($rel === 'father') {
            $family['father_surname']        = $r['last_name'];
            $family['father_first_name']     = $r['first_name'];
            $family['father_middle_name']    = $r['middle_name'];
            $family['father_name_extension'] = $r['name_extension'];
        } elseif ($rel === 'mother') {
            $family['mother_surname']        = $r['last_name'];
            $family['mother_first_name']     = $r['first_name'];
            $family['mother_middle_name']    = $r['middle_name'];
        }
    }

    // Load children linked to any family_id belonging to this employee
    $children = [];
    if (!empty($familyIds)) {
        $placeholders = implode(',', array_fill(0, count($familyIds), '?'));
        $cStmt = $pdo->prepare("
            SELECT first_name, middle_name, last_name, date_of_birth
            FROM children
            WHERE family_id IN ($placeholders)
            ORDER BY children_id ASC
        ");
        $cStmt->execute($familyIds);

        foreach ($cStmt->fetchAll() as $c) {
            $fullName = trim(implode(' ', array_filter([
                $c['first_name'] ?? '',
                $c['middle_name'] ?? '',
                $c['last_name'] ?? ''
            ])));
            $children[] = [
                'full_name'     => $fullName,
                'date_of_birth' => $c['date_of_birth']
            ];
        }
    }

    echo json_encode([
        'success'  => true,
        'family'   => empty($family) ? null : $family,
        'children' => $children
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $children = $in['children'] ?? [];

    try {
        $pdo->beginTransaction();

        // Delete old children first (to avoid foreign key constraint errors)
        $oldFamStmt = $pdo->prepare("SELECT family_id FROM family_background WHERE personal_id = :pid");
        $oldFamStmt->execute([':pid' => $personalId]);
        $oldIds = $oldFamStmt->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($oldIds)) {
            $placeholders = implode(',', array_fill(0, count($oldIds), '?'));
            $pdo->prepare("DELETE FROM children WHERE family_id IN ($placeholders)")->execute($oldIds);
        }

        // Delete old family_background rows for this employee
        $pdo->prepare("DELETE FROM family_background WHERE personal_id = :pid")
            ->execute([':pid' => $personalId]);

        $insFam = $pdo->prepare("
            INSERT INTO family_background (
                personal_id, relationship, first_name, middle_name, last_name,
                name_extension, occupation, employer_business_name, business_address, telephone_no
            ) VALUES (
                :pid, :rel, :first_name, :middle_name, :last_name,
                :name_extension, :occupation, :employer, :business_addr, :telephone_no
            )
        ");

        $childFamilyId = null;

        // 1. Spouse row
        $spouseFirst = trim($in['spouse_first_name'] ?? '');
        $spouseLast  = trim($in['spouse_surname'] ?? '');
        if ($spouseFirst !== '' || $spouseLast !== '') {
            $insFam->execute([
                ':pid'            => $personalId,
                ':rel'            => 'Spouse',
                ':first_name'     => $spouseFirst ?: null,
                ':middle_name'    => trim($in['spouse_middle_name'] ?? '') ?: null,
                ':last_name'      => $spouseLast ?: null,
                ':name_extension' => trim($in['spouse_name_extension'] ?? '') ?: null,
                ':occupation'     => trim($in['spouse_occupation'] ?? '') ?: null,
                ':employer'       => trim($in['spouse_employer'] ?? '') ?: null,
                ':business_addr'  => trim($in['spouse_business_addr'] ?? '') ?: null,
                ':telephone_no'   => trim($in['spouse_contact_no'] ?? '') ?: null,
            ]);
            $childFamilyId = (int) $pdo->lastInsertId();
        }

        // 2. Father row
        $fatherFirst = trim($in['father_first_name'] ?? '');
        $fatherLast  = trim($in['father_surname'] ?? '');
        if ($fatherFirst !== '' || $fatherLast !== '') {
            $insFam->execute([
                ':pid'            => $personalId,
                ':rel'            => 'Father',
                ':first_name'     => $fatherFirst ?: null,
                ':middle_name'    => trim($in['father_middle_name'] ?? '') ?: null,
                ':last_name'      => $fatherLast ?: null,
                ':name_extension' => trim($in['father_name_extension'] ?? '') ?: null,
                ':occupation'     => null,
                ':employer'       => null,
                ':business_addr'  => null,
                ':telephone_no'   => null,
            ]);
            if (!$childFamilyId) {
                $childFamilyId = (int) $pdo->lastInsertId();
            }
        }

        // 3. Mother row
        $motherFirst = trim($in['mother_first_name'] ?? '');
        $motherLast  = trim($in['mother_surname'] ?? '');
        if ($motherFirst !== '' || $motherLast !== '') {
            $insFam->execute([
                ':pid'            => $personalId,
                ':rel'            => 'Mother',
                ':first_name'     => $motherFirst ?: null,
                ':middle_name'    => trim($in['mother_middle_name'] ?? '') ?: null,
                ':last_name'      => $motherLast ?: null,
                ':name_extension' => null,
                ':occupation'     => null,
                ':employer'       => null,
                ':business_addr'  => null,
                ':telephone_no'   => null,
            ]);
            if (!$childFamilyId) {
                $childFamilyId = (int) $pdo->lastInsertId();
            }
        }

        // 4. Insert children (split full_name into first_name, middle_name, last_name)
        if ($childFamilyId && !empty($children)) {
            $insChild = $pdo->prepare("
                INSERT INTO children (family_id, first_name, middle_name, last_name, date_of_birth)
                VALUES (:fid, :first_name, :middle_name, :last_name, :dob)
            ");

            foreach ($children as $child) {
                $rawName = trim($child['full_name'] ?? '');
                $dob     = trim($child['date_of_birth'] ?? '') ?: null;
                if ($rawName === '') continue;

                $parts = preg_split('/\s+/', $rawName);
                $cFirst  = $parts[0] ?? '';
                $cLast   = count($parts) > 1 ? $parts[count($parts) - 1] : null;
                $cMiddle = count($parts) > 2 ? implode(' ', array_slice($parts, 1, -1)) : null;

                $insChild->execute([
                    ':fid'         => $childFamilyId,
                    ':first_name'  => $cFirst ?: null,
                    ':middle_name' => $cMiddle ?: null,
                    ':last_name'   => $cLast ?: null,
                    ':dob'         => $dob
                ]);
            }
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Family Background saved successfully.']);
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

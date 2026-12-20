<?php
// C:\laragon\www\cch-hris\api\config\db.php
header('Content-Type: application/json; charset=utf-8');

$host = '127.0.0.1';
$port = 3306;
$db   = 'personal_data_sheet';
$user = 'root';
$pass = ''; // Change if you set a MySQL root password
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => 'Database connection failed: ' . $e->getMessage()
    ]);
    exit;
}

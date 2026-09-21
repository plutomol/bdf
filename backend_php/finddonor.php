<?php

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

$raw = file_get_contents('php://input');
$data = json_decode($raw, true) ?: [];
$blood = isset($data['bloodGroup']) ? trim($data['bloodGroup']) : '';
$address = isset($data['address']) ? trim($data['address']) : '';

// DB credentials: prefer environment variables, fallback to defaults
$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbName = getenv('DB_NAME') ?: 'bdf_project_db';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';
$charset = 'utf8mb4';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$charset}";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);

    // Base query - adjust table name if your users table is named differently
    $sql = "SELECT user_id, name, blood_group, phone, location, active_donor FROM user WHERE active_donor=true";
    $params = [];

    if ($blood !== '') {
        $sql .= " AND blood_group = :blood";
        $params[':blood'] = $blood;
    }

    if ($address !== '') {
        // partial match on address
        $sql .= " AND location LIKE :addr";
        $params[':addr'] = "%{$address}%";
    }

    $sql .= " ORDER BY name ASC LIMIT 50";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    echo json_encode($rows);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error', 'message' => $e->getMessage()]);
}

?>

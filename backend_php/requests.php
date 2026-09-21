<?php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$userId = $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;
if ($userId === null) {
    http_response_code(401);
    echo json_encode(['message' => 'You must be logged in to view requests.']);
    exit;
}

// Keep these values consistent with the PHP files serving the other endpoints.
$database = new PDO(
    'mysql:host=localhost;dbname=bdf_project_db;charset=utf8mb4',
    'root',
    '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$sentQuery = $database->prepare(
        'SELECT r.request_id, r.requester_id, r.donor_id, donor.name AS donor_name,
            donor.phone AS donor_phone,
            r.request_date, r.status
     FROM Requests AS r
     INNER JOIN `user` AS donor ON donor.user_id = r.donor_id
    WHERE r.requester_id = :user_id
     ORDER BY r.request_date DESC, r.request_id DESC'
);
$receivedQuery = $database->prepare(
    'SELECT r.request_id, r.requester_id, r.donor_id, requester.name AS requester_name,
            r.request_date, r.status
     FROM Requests AS r
     INNER JOIN `user` AS requester ON requester.user_id = r.requester_id
     WHERE r.donor_id = :user_id
     ORDER BY r.request_date DESC, r.request_id DESC'
);

$sentQuery->execute(['user_id' => $userId]);
$receivedQuery->execute(['user_id' => $userId]);

echo json_encode([
    'sent' => $sentQuery->fetchAll(),
    'received' => $receivedQuery->fetchAll(),
]);
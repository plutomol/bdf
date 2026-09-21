<?php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['message' => 'Only POST requests are allowed.']);
    exit;
}

$userId = $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;
if ($userId === null) {
    http_response_code(401);
    echo json_encode(['message' => 'You must be logged in to update requests.']);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true);
$requestId = $payload['request_id'] ?? null;
$status = $payload['status'] ?? null;
$allowedStatuses = ['Accepted', 'Rejected'];

if (!is_numeric($requestId) || !in_array($status, $allowedStatuses, true)) {
    http_response_code(400);
    echo json_encode(['message' => 'A valid request ID and status are required.']);
    exit;
}

$database = new PDO(
    'mysql:host=localhost;dbname=bdf_project_db;charset=utf8mb4',
    'root',
    '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$update = $database->prepare(
    'UPDATE requests
     SET status = :status
     WHERE request_id = :request_id AND donor_id = :donor_id'
);
$update->execute([
    'status' => $status,
    'request_id' => (int) $requestId,
    'donor_id' => $userId,
]);

if ($update->rowCount() === 0) {
    http_response_code(404);
    echo json_encode(['message' => 'Request not found or already Accepted/Rejected.']);
    exit;
}

echo json_encode([
    'message' => "Request $status successfully.",
    'request_id' => (int) $requestId,
    'status' => $status,
]);

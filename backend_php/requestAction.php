<?php
session_start();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['message' => 'Method not allowed.']);
    exit;
}

$requesterId = $_SESSION['user_id']
    ?? $_SESSION['id']
    ?? $_SESSION['userId']
    ?? $_SESSION['user']['id']
    ?? null;
$payload = json_decode(file_get_contents('php://input'), true) ?? [];
$donorId = $payload['donor_id'] ?? null;

if (!$requesterId) {
    http_response_code(401);
    echo json_encode(['message' => 'You must be logged in to send a request.']);
    exit;
}

if (!filter_var($donorId, FILTER_VALIDATE_INT) || (int) $donorId < 1) {
    http_response_code(400);
    echo json_encode(['message' => 'A valid donor ID is required.']);
    exit;
}
if ($requesterId==$donorId) {
   http_response_code(400);
    echo json_encode(['message' => 'Cannot request to self !']);
    exit;
}

require_once __DIR__ . '/db.php';

try {
    if (isset($conn) && $conn instanceof mysqli) {
        $statement = $conn->prepare(
            'INSERT INTO requests (requester_id, donor_id, status) VALUES (?, ?, ?)'
        );
        $status = 'pending';
        $statement->bind_param('iis', $requesterId, $donorId, $status);
        $statement->execute();
        $statement->close();
    }  else {
        throw new RuntimeException('No supported database connection was found.');
    }

    echo json_encode(['message' => 'Request sent successfully.', 'status' => 'pending']);
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(500);
    echo json_encode(['message' => 'Unable to save the request.']);
}

<?php
session_start();

header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Credentials: true');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['message' => 'Only GET requests are allowed.']);
    exit;
}

if (empty($_SESSION['email'])) {
    http_response_code(401);
    echo json_encode(['message' => 'You must be logged in to read donor status.']);
    exit;
}

// Keep these credentials the same as loginAction.php.
$database = new mysqli('localhost', 'root', '', 'bdf_project_db');

if ($database->connect_error) {
    http_response_code(500);
    echo json_encode(['message' => 'Unable to connect to the database.']);
    exit;
}

$statement = $database->prepare('SELECT active_donor FROM `user` WHERE email = ? LIMIT 1');
$statement->bind_param('s', $_SESSION['email']);
$statement->execute();
$result = $statement->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    http_response_code(404);
    echo json_encode(['message' => 'User not found.']);
    $statement->close();
    $database->close();
    exit;
}

$statement->close();
$database->close();

echo json_encode(['active_donor' => (bool) $user['active_donor']]);
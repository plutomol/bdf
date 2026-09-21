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

$userId = $_SESSION['user_id'] ?? null;
if ($userId === null) {
    http_response_code(401);
    echo json_encode(['message' => 'You are not logged in.']);
    exit;
}

try {
    $database = new PDO(
        'mysql:host=localhost;dbname=bdf_project_db;charset=utf8mb4',
        'root',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );

    $statement = $database->prepare('SELECT name FROM user WHERE user_id = :user_id LIMIT 1');
    $statement->execute(['user_id' => $userId]);
    $user = $statement->fetch();

    if (!$user) {
        http_response_code(404);
        echo json_encode(['message' => 'User not found.']);
        exit;
    }

    echo json_encode(['name' => $user['name']]);
} catch (PDOException $error) {
    http_response_code(500);
    echo json_encode(['message' => 'Database connection failed.']);
}

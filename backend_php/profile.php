<?php
session_start();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Credentials: true');

if (empty($_SESSION['email'])) {
    http_response_code(401);
    echo json_encode(['message' => 'You are not logged in.']);
    exit;
}

$host = 'localhost';
$dbName = 'bdf_project_db';
$dbUser = 'root';
$dbPassword = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbName;charset=utf8mb4",
        $dbUser,
        $dbPassword,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $statement = $pdo->prepare('SELECT name, email FROM user WHERE email = :email LIMIT 1');
    $statement->execute(['email' => $_SESSION['email']]);

    $user = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        http_response_code(404);
        echo json_encode(['message' => 'User not found.']);
        exit;
    }

    echo json_encode(['user' => $user]);
} catch (PDOException $error) {
    http_response_code(500);
    echo json_encode(['message' => 'Database connection failed.']);
}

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

try {
    $database = new PDO(
        'mysql:host=localhost;dbname=bdf_project_db;charset=utf8mb4',
        'root',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );

    $statement = $database->query(
        'SELECT campaign_id, campaign_name, description, location, organizer, campaign_date, status
         FROM campaign
         ORDER BY campaign_date ASC, campaign_id ASC'
    );

    echo json_encode(['campaigns' => $statement->fetchAll()]);
} catch (PDOException $error) {
    http_response_code(500);
    echo json_encode(['message' => 'Database connection failed.']);
}
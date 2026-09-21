<?php

session_start();

header('Content-Type: text/plain; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';

if ($email === '' || $password === '') {
    echo 'fail';
    exit;
}

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'bdf_project_db';

$mysqli = new mysqli($dbHost, $dbUser, $dbPass, $dbName);

if ($mysqli->connect_error) {
    error_log('DB connection failed: ' . $mysqli->connect_error);
    echo 'fail';
    exit;
}

$stmt = $mysqli->prepare(
    'SELECT user_id, password FROM user WHERE email = ? LIMIT 1'
);

if (!$stmt) {
    error_log('Prepare failed: ' . $mysqli->error);
    echo 'fail';
    $mysqli->close();
    exit;
}

$stmt->bind_param('s', $email);
$stmt->execute();

$stmt->bind_result($userId, $dbPassword);

if ($stmt->fetch()) {

    $isValid = false;

    // Hashed password
    if (password_verify($password, $dbPassword)) {
        $isValid = true;
    }

    // Plain-text fallback
    elseif ($password === $dbPassword) {
        $isValid = true;
    }

    if ($isValid) {
        session_regenerate_id(true);

        $_SESSION['email'] = $email;
        $_SESSION['user_id'] = $userId;
    }

    echo $isValid ? 'success' : 'fail';

} else {
    echo 'fail';
}

$stmt->close();
$mysqli->close();

?>

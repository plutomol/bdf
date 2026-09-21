<?php
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'bdf_project_db';

$conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($conn->connect_error) {
    error_log('DB connection failed: ' . $conn->connect_error);
    echo 'fail';
    exit;
}
?>
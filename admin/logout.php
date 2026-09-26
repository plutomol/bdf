<?php
declare(strict_types=1);
require __DIR__ . '/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

admin_require_login();
admin_verify_csrf();
unset($_SESSION['admin_id'], $_SESSION['admin_email'], $_SESSION['admin_csrf']);
session_regenerate_id(true);
header('Location: login.php');
exit;
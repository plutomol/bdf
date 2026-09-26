<?php
declare(strict_types=1);

session_start();

function admin_database(): PDO
{
    static $database = null;

    if ($database === null) {
        $database = new PDO(
            'mysql:host=localhost;dbname=bdf_project_db;charset=utf8mb4',
            'root',
            '',
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    }

    return $database;
}

function admin_escape(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function admin_require_login(): void
{
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

function admin_csrf_token(): string
{
    if (empty($_SESSION['admin_csrf'])) {
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['admin_csrf'];
}

function admin_verify_csrf(): void
{
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals(admin_csrf_token(), $submittedToken)) {
        http_response_code(400);
        exit('Invalid request token. Please go back and try again.');
    }
}

function admin_redirect(string $message): never
{
    $_SESSION['admin_notice'] = $message;
    header('Location: index.php');
    exit;
}
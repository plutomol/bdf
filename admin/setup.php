<?php
declare(strict_types=1);
require __DIR__ . '/common.php';

$error = '';
$adminCount = (int) admin_database()->query('SELECT COUNT(*) FROM admin')->fetchColumn();

if ($adminCount > 0) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmation = $_POST['password_confirmation'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirmation) {
        $error = 'Passwords do not match.';
    } else {
        $statement = admin_database()->prepare('INSERT INTO admin (email, password) VALUES (?, ?)');
        $statement->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
        header('Location: login.php?created=1');
        exit;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create administrator | BDF</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body class="auth-page">
    <main class="auth-panel">
        <p class="eyebrow">Blood Donor Finder</p>
        <h1>Create first admin</h1>
        <p class="muted">This setup page closes automatically after the first admin account is created.</p>
        <?php if ($error !== ''): ?><p class="message error"><?= admin_escape($error) ?></p><?php endif; ?>
        <form method="post" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= admin_escape(admin_csrf_token()) ?>">
            <label>Email<input type="email" name="email" autocomplete="email" required value="<?= admin_escape($_POST['email'] ?? '') ?>"></label>
            <label>Password<input type="password" name="password" autocomplete="new-password" minlength="8" required></label>
            <label>Confirm password<input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required></label>
            <button type="submit" class="button primary">Create admin account</button>
        </form>
    </main>
</body>
</html>
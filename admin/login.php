<?php
declare(strict_types=1);
require __DIR__ . '/common.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $statement = admin_database()->prepare('SELECT admin_id, email, password FROM admin WHERE email = ? LIMIT 1');
    $statement->execute([$email]);
    $admin = $statement->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['admin_id'];
        $_SESSION['admin_email'] = $admin['email'];
        unset($_SESSION['admin_csrf']);
        header('Location: index.php');
        exit;
    }

    $error = 'Email or password is incorrect.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin login | BDF</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body class="auth-page">
    <main class="auth-panel">
        <p class="eyebrow">Blood Donor Finder</p>
        <h1>Admin login</h1>
        <?php if (isset($_GET['created'])): ?><p class="message success">Admin account created. Sign in to continue.</p><?php endif; ?>
        <?php if ($error !== ''): ?><p class="message error"><?= admin_escape($error) ?></p><?php endif; ?>
        <form method="post" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= admin_escape(admin_csrf_token()) ?>">
            <label>Email<input type="email" name="email" autocomplete="username" required value="<?= admin_escape($_POST['email'] ?? '') ?>"></label>
            <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
            <button type="submit" class="button primary">Sign in</button>
        </form>
        <?php if ((int) admin_database()->query('SELECT COUNT(*) FROM admin')->fetchColumn() === 0): ?>
            <p class="auth-footer"><a href="setup.php">Create the first admin account</a></p>
        <?php endif; ?>
    </main>
</body>
</html>
<?php
declare(strict_types=1);
require __DIR__ . '/common.php';
admin_require_login();

$database = admin_database();
$csrfToken = admin_csrf_token();
$campaignStatuses = ['upcoming', 'active', 'completed', 'cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_donor') {
        $statement = $database->prepare('UPDATE `user` SET active_donor = IF(active_donor = 1, 0, 1) WHERE user_id = ?');
        $statement->execute([(int) ($_POST['user_id'] ?? 0)]);
        admin_redirect('Donor availability updated.');
    }

    if ($action === 'delete_user') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $database->beginTransaction();
        try {
            $statement = $database->prepare('DELETE FROM requests WHERE requester_id = ? OR donor_id = ?');
            $statement->execute([$userId, $userId]);
            $statement = $database->prepare('DELETE FROM `user` WHERE user_id = ?');
            $statement->execute([$userId]);
            $database->commit();
            admin_redirect('User and related requests deleted.');
        } catch (Throwable $error) {
            $database->rollBack();
            throw $error;
        }
    }

    if ($action === 'save_campaign') {
        $campaignId = (int) ($_POST['campaign_id'] ?? 0);
        $name = trim($_POST['campaign_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $organizer = trim($_POST['organizer'] ?? '');
        $campaignDate = trim($_POST['campaign_date'] ?? '');
        $status = $_POST['status'] ?? 'upcoming';
        $parsedDate = $campaignDate === '' ? null : DateTime::createFromFormat('!Y-m-d', $campaignDate);
        $dateIsValid = $campaignDate === '' || ($parsedDate && $parsedDate->format('Y-m-d') === $campaignDate);

        if ($name === '' || !$dateIsValid || !in_array($status, $campaignStatuses, true)) {
            admin_redirect('Campaign name, date, or status is invalid.');
        }

        if ($campaignId > 0) {
            $statement = $database->prepare(
                'UPDATE campaign SET campaign_name = ?, description = ?, location = ?, organizer = ?, campaign_date = ?, status = ? WHERE campaign_id = ?'
            );
            $statement->execute([$name, $description, $location, $organizer, $campaignDate ?: null, $status, $campaignId]);
            admin_redirect('Campaign updated.');
        }

        $statement = $database->prepare(
            'INSERT INTO campaign (campaign_name, description, location, organizer, campaign_date, status) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([$name, $description, $location, $organizer, $campaignDate ?: null, $status]);
        admin_redirect('Campaign created.');
    }

    if ($action === 'delete_campaign') {
        $statement = $database->prepare('DELETE FROM campaign WHERE campaign_id = ?');
        $statement->execute([(int) ($_POST['campaign_id'] ?? 0)]);
        admin_redirect('Campaign deleted.');
    }

    if ($action === 'report') {
        $report = $_POST['report'] ?? 'users';
        $reports = [
            'users' => ['users.csv', ['user_id', 'name', 'email', 'phone', 'location', 'blood_group', 'active_donor'], 'SELECT user_id, name, email, phone, location, blood_group, active_donor FROM `user` ORDER BY user_id'],
            'campaigns' => ['campaigns.csv', ['campaign_id', 'campaign_name', 'description', 'location', 'organizer', 'campaign_date', 'status'], 'SELECT campaign_id, campaign_name, description, location, organizer, campaign_date, status FROM campaign ORDER BY campaign_date, campaign_id'],
            'requests' => ['requests.csv', ['request_id', 'requester_id', 'donor_id', 'request_date', 'status'], 'SELECT request_id, requester_id, donor_id, request_date, status FROM requests ORDER BY request_date, request_id'],
        ];
        if (!isset($reports[$report])) {
            admin_redirect('Choose a valid report.');
        }
        [$filename, $headers, $query] = $reports[$report];
        $rows = $database->query($query)->fetchAll(PDO::FETCH_NUM);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $output = fopen('php://output', 'w');
        fputcsv($output, $headers);
        foreach ($rows as $row) {
            fputcsv($output, $row);
        }
        fclose($output);
        exit;
    }
}

$notice = $_SESSION['admin_notice'] ?? '';
unset($_SESSION['admin_notice']);
$users = $database->query('SELECT user_id, name, email, phone, location, blood_group, active_donor FROM `user` ORDER BY user_id DESC')->fetchAll();
$campaigns = $database->query('SELECT campaign_id, campaign_name, description, location, organizer, campaign_date, status FROM campaign ORDER BY campaign_date, campaign_id')->fetchAll();
$counts = [
    'users' => (int) $database->query('SELECT COUNT(*) FROM `user`')->fetchColumn(),
    'active_donors' => (int) $database->query('SELECT COUNT(*) FROM `user` WHERE active_donor = 1')->fetchColumn(),
    'campaigns' => (int) $database->query('SELECT COUNT(*) FROM campaign')->fetchColumn(),
    'requests' => (int) $database->query('SELECT COUNT(*) FROM requests')->fetchColumn(),
];
$editCampaign = null;
if (isset($_GET['edit'])) {
    $statement = $database->prepare('SELECT campaign_id, campaign_name, description, location, organizer, campaign_date, status FROM campaign WHERE campaign_id = ?');
    $statement->execute([(int) $_GET['edit']]);
    $editCampaign = $statement->fetch() ?: null;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin panel | BDF</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="index.php">BDF <span>Admin</span></a>
        <div class="account"><span><?= admin_escape($_SESSION['admin_email'] ?? '') ?></span><form method="post" action="logout.php"><input type="hidden" name="csrf_token" value="<?= admin_escape($csrfToken) ?>"><button type="submit" class="button secondary">Sign out</button></form></div>
    </header>
    <main class="container">
        <div class="page-heading"><div><p class="eyebrow">Administration</p><h1>Dashboard</h1></div></div>
        <?php if ($notice !== ''): ?><p class="message success"><?= admin_escape($notice) ?></p><?php endif; ?>
        <section class="stats" aria-label="Overview">
            <div class="stat"><span>Users</span><strong><?= $counts['users'] ?></strong></div>
            <div class="stat"><span>Active donors</span><strong><?= $counts['active_donors'] ?></strong></div>
            <div class="stat"><span>Campaigns</span><strong><?= $counts['campaigns'] ?></strong></div>
            <div class="stat"><span>Requests</span><strong><?= $counts['requests'] ?></strong></div>
        </section>

        <section class="section" id="users">
            <div class="section-heading"><div><p class="eyebrow">People</p><h2>Manage users</h2></div></div>
            <div class="table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Location</th><th>Blood</th><th>Donor</th><th>Actions</th></tr></thead><tbody>
                <?php foreach ($users as $user): ?>
                    <tr><td><?= admin_escape($user['name']) ?></td><td><?= admin_escape($user['email']) ?></td><td><?= admin_escape($user['phone']) ?></td><td><?= admin_escape($user['location']) ?></td><td><?= admin_escape($user['blood_group']) ?></td><td><span class="status <?= $user['active_donor'] ? 'status-on' : '' ?>"><?= $user['active_donor'] ? 'Active' : 'Off' ?></span></td><td><div class="actions">
                        <form method="post"><input type="hidden" name="csrf_token" value="<?= admin_escape($csrfToken) ?>"><input type="hidden" name="action" value="toggle_donor"><input type="hidden" name="user_id" value="<?= (int) $user['user_id'] ?>"><button class="button secondary" type="submit"><?= $user['active_donor'] ? 'Disable' : 'Enable' ?></button></form>
                        <form method="post" onsubmit="return confirm('Delete this user and their related requests?')"><input type="hidden" name="csrf_token" value="<?= admin_escape($csrfToken) ?>"><input type="hidden" name="action" value="delete_user"><input type="hidden" name="user_id" value="<?= (int) $user['user_id'] ?>"><button class="button danger" type="submit">Delete</button></form>
                    </div></td></tr>
                <?php endforeach; ?>
                <?php if (!$users): ?><tr><td colspan="7" class="empty">No users found.</td></tr><?php endif; ?>
            </tbody></table></div>
        </section>

        <section class="section" id="campaigns">
            <div class="section-heading"><div><p class="eyebrow">Events</p><h2>Manage campaigns</h2></div></div>
            <form method="post" class="campaign-form">
                <input type="hidden" name="csrf_token" value="<?= admin_escape($csrfToken) ?>"><input type="hidden" name="action" value="save_campaign"><input type="hidden" name="campaign_id" value="<?= (int) ($editCampaign['campaign_id'] ?? 0) ?>">
                <label class="wide">Campaign name<input name="campaign_name" required maxlength="255" value="<?= admin_escape($editCampaign['campaign_name'] ?? '') ?>"></label>
                <label>Description<textarea name="description" rows="3"><?= admin_escape($editCampaign['description'] ?? '') ?></textarea></label>
                <label>Location<input name="location" maxlength="255" value="<?= admin_escape($editCampaign['location'] ?? '') ?>"></label>
                <label>Organizer<input name="organizer" maxlength="255" value="<?= admin_escape($editCampaign['organizer'] ?? '') ?>"></label>
                <label>Date<input type="date" name="campaign_date" value="<?= admin_escape($editCampaign['campaign_date'] ?? '') ?>"></label>
                <label>Status<select name="status"><?php foreach ($campaignStatuses as $status): ?><option value="<?= admin_escape($status) ?>" <?= ($editCampaign['status'] ?? 'upcoming') === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option><?php endforeach; ?></select></label>
                <div class="form-actions"><button type="submit" class="button primary"><?= $editCampaign ? 'Save campaign' : 'Add campaign' ?></button><?php if ($editCampaign): ?><a class="button secondary" href="index.php#campaigns">Cancel edit</a><?php endif; ?></div>
            </form>
            <div class="table-wrap"><table><thead><tr><th>Campaign</th><th>Date</th><th>Location</th><th>Organizer</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                <?php foreach ($campaigns as $campaign): ?>
                    <tr><td><strong><?= admin_escape($campaign['campaign_name']) ?></strong><small><?= admin_escape($campaign['description']) ?></small></td><td><?= admin_escape($campaign['campaign_date']) ?></td><td><?= admin_escape($campaign['location']) ?></td><td><?= admin_escape($campaign['organizer']) ?></td><td><?= admin_escape(ucfirst($campaign['status'] ?? '')) ?></td><td><div class="actions"><a class="button secondary" href="?edit=<?= (int) $campaign['campaign_id'] ?>#campaigns">Edit</a><form method="post" onsubmit="return confirm('Delete this campaign?')"><input type="hidden" name="csrf_token" value="<?= admin_escape($csrfToken) ?>"><input type="hidden" name="action" value="delete_campaign"><input type="hidden" name="campaign_id" value="<?= (int) $campaign['campaign_id'] ?>"><button class="button danger" type="submit">Delete</button></form></div></td></tr>
                <?php endforeach; ?>
                <?php if (!$campaigns): ?><tr><td colspan="6" class="empty">No campaigns found.</td></tr><?php endif; ?>
            </tbody></table></div>
        </section>

        <section class="section" id="reports">
            <div class="section-heading"><div><p class="eyebrow">Export</p><h2>Generate report</h2></div></div>
            <form method="post" class="report-form"><input type="hidden" name="csrf_token" value="<?= admin_escape($csrfToken) ?>"><input type="hidden" name="action" value="report"><label for="report">Report type</label><select id="report" name="report"><option value="users">Users</option><option value="campaigns">Campaigns</option><option value="requests">Requests</option></select><button type="submit" class="button primary">Download CSV</button></form>
        </section>
    </main>
</body>
</html>
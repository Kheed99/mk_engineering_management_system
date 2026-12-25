<?php
// Admin: edit a staff account.
require __DIR__ . '/../../includes/init.php';
require_role(['admin']);

$pageTitle = 'Edit Staff Account';
$activeNav = 'staff';

$id = whole_number($_GET['id'] ?? '');
$stmt = $pdo->prepare("SELECT * FROM Users WHERE user_id = ? AND role = 'staff'");
$stmt->execute([$id]);
$user = $stmt->fetch();
if (!$user) {
    flash('Staff account not found.', 'danger');
    redirect('admin/staff/list.php');
}

$errors = [];
$v = ['name' => $user['name'], 'email' => $user['email']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($v as $key => $_) {
        $v[$key] = trim($_POST[$key] ?? '');
    }
    $password = $_POST['password'] ?? '';

    if ($v['name'] === '' || mb_strlen($v['name']) > 100) {
        $errors[] = 'Full name is required (up to 100 characters).';
    }
    if ($v['email'] !== '' && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'The email address looks invalid.';
    }
    if ($password !== '' && strlen($password) < 8) {
        $errors[] = 'A new password must be at least 8 characters.';
    }

    if (!$errors) {
        $email = $v['email'] !== '' ? $v['email'] : null;
        if ($password !== '') {
            $stmt = $pdo->prepare("UPDATE Users SET name = ?, email = ?, password = ? WHERE user_id = ?");
            $stmt->execute([$v['name'], $email, password_hash($password, PASSWORD_DEFAULT), $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE Users SET name = ?, email = ? WHERE user_id = ?");
            $stmt->execute([$v['name'], $email, $id]);
        }
        flash('Staff account updated.');
        redirect('admin/staff/list.php');
    }
}

include __DIR__ . '/../../includes/header.php';
?>
<div class="page-title"><h3>Edit staff account</h3></div>
<?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" class="card card-body p-4 col-lg-6" autocomplete="off">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Username</label>
        <input type="text" class="form-control" value="<?= e($user['username']) ?>" disabled></div>
    <div class="mb-3"><label class="form-label">Full name</label>
        <input type="text" name="name" class="form-control" maxlength="100" value="<?= e($v['name']) ?>" required></div>
    <div class="mb-3"><label class="form-label">Email (optional)</label>
        <input type="email" name="email" class="form-control" maxlength="100" value="<?= e($v['email']) ?>"></div>
    <div class="mb-3"><label class="form-label">Reset password</label>
        <input type="password" name="password" class="form-control" minlength="8" autocomplete="new-password">
        <div class="form-text">Leave blank to keep the current password.</div></div>
    <div><button class="btn btn-primary">Save changes</button> <a href="list.php" class="btn btn-outline-primary">Cancel</a></div>
</form>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

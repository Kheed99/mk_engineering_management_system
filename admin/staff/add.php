<?php
// Admin: create a staff account. Only the admin can do this.
require __DIR__ . '/../../includes/init.php';
require_role(['admin']);

$pageTitle = 'Create Staff Account';
$activeNav = 'staff';

$errors = [];
$v = ['name' => '', 'username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($v as $key => $_) {
        $v[$key] = trim($_POST[$key] ?? '');
    }
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if ($v['name'] === '' || mb_strlen($v['name']) > 100) {
        $errors[] = 'Full name is required (up to 100 characters).';
    }
    if (!preg_match('/^[A-Za-z0-9_.-]{3,30}$/', $v['username'])) {
        $errors[] = 'Username must be 3-30 characters: letters, numbers, dot, dash or underscore.';
    }
    if ($v['email'] !== '' && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'The email address looks invalid.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    if (!$errors) {
        $check = $pdo->prepare("SELECT 1 FROM Users WHERE username = ?");
        $check->execute([$v['username']]);
        if ($check->fetchColumn()) {
            $errors[] = 'That username is already taken.';
        }
    }

    if (!$errors) {
        // The role is fixed to 'staff' so this form can only create staff accounts.
        $stmt = $pdo->prepare("INSERT INTO Users (name, username, password, role, email) VALUES (?, ?, ?, 'staff', ?)");
        $stmt->execute([
            $v['name'],
            $v['username'],
            password_hash($password, PASSWORD_DEFAULT),
            $v['email'] !== '' ? $v['email'] : null,
        ]);
        flash('Staff account created for ' . $v['name'] . '.');
        redirect('admin/staff/list.php');
    }
}

include __DIR__ . '/../../includes/header.php';
?>
<div class="page-title"><h3>Create staff account</h3></div>
<?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" class="card card-body p-4 col-lg-6" autocomplete="off">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Full name</label>
        <input type="text" name="name" class="form-control" maxlength="100" value="<?= e($v['name']) ?>" required></div>
    <div class="mb-3"><label class="form-label">Username</label>
        <input type="text" name="username" class="form-control" maxlength="30" value="<?= e($v['username']) ?>" required></div>
    <div class="mb-3"><label class="form-label">Email (optional)</label>
        <input type="email" name="email" class="form-control" maxlength="100" value="<?= e($v['email']) ?>"></div>
    <div class="row">
        <div class="col-md-6 mb-3"><label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" minlength="8" autocomplete="new-password" required></div>
        <div class="col-md-6 mb-3"><label class="form-label">Confirm password</label>
            <input type="password" name="confirm" class="form-control" minlength="8" autocomplete="new-password" required></div>
    </div>
    <div class="form-text mb-3 mt-0">Give the password to the staff member in person. It is stored hashed and cannot be read back.</div>
    <div><button class="btn btn-primary">Create account</button> <a href="list.php" class="btn btn-outline-primary">Cancel</a></div>
</form>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

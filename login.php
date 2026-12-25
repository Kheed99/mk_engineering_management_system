<?php
// Login for staff, admin and customers.
require __DIR__ . '/includes/init.php';

if (current_role()) {
    redirect(dashboard_path());
}

$pageTitle = 'Log in';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM Users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    // Compare against the stored hash; the plain password is never stored.
    if ($user && password_verify($password, $user['password'])) {
        // New session id after login prevents session fixation.
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['name']    = $user['name'];
        $_SESSION['role']    = $user['role'];
        redirect(dashboard_path());
    }
    $error = 'Invalid username or password.';
}

include __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-5 col-lg-4">
        <div class="card mt-4">
            <div class="card-body p-4">
                <h4 class="mb-1">Log in</h4>
                <p class="text-muted small">For MK Engineering staff and admin, and for customers who have registered.</p>

                <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>

                <form method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="username">Username (customers: your email)</label>
                        <input type="text" class="form-control" id="username" name="username" autocomplete="username"
                               value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input type="password" class="form-control" id="password" name="password"
                               autocomplete="current-password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Log in</button>
                </form>
            </div>
        </div>
        <p class="text-center mt-3 small mb-1">New customer? <a href="<?= e(url('register.php')) ?>">Create an account</a> (optional, you can also send inquiries without one)</p>
        <p class="text-center small"><a href="<?= e(url('index.php')) ?>">&larr; Back to home</a></p>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>

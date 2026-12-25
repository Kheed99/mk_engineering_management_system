<?php
// Optional customer registration.
require __DIR__ . '/includes/init.php';

if (current_role()) {
    redirect(dashboard_path());
}

$pageTitle = 'Create an account';
$errors = [];
$name = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name     = trim($_POST['name'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Please enter your name (up to 100 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 50) {
        $errors[] = 'Please enter a valid email address (up to 50 characters). You will use it to log in.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'The password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }
    if (!$errors) {
        $dup = $pdo->prepare("SELECT 1 FROM Users WHERE username = ?");
        $dup->execute([$email]);
        if ($dup->fetchColumn()) {
            $errors[] = 'An account with that email already exists. Try logging in instead.';
        }
    }

    if (!$errors) {
        // The role is fixed to 'customer': this form can never create staff or admin accounts.
        $stmt = $pdo->prepare("INSERT INTO Users (name, username, password, role, email) VALUES (?, ?, ?, 'customer', ?)");
        $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $email]);

        // Log the new customer in straight away.
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $pdo->lastInsertId();
        $_SESSION['name']    = $name;
        $_SESSION['role']    = 'customer';
        flash('Welcome, ' . $name . '! Your account is ready.');
        redirect('customer/dashboard.php');
    }
}

include __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card mt-3">
            <div class="card-body p-4">
                <h4 class="mb-1">Create a customer account</h4>
                <p class="text-muted small">
                    Optional. With an account you can track your inquiries and view your quotations and invoices online.
                    You can still send inquiries without one.
                </p>

                <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>

                <form method="post" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="name">Your name</label>
                        <input type="text" class="form-control" id="name" name="name" maxlength="100" value="<?= e($name) ?>" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email (this is your login)</label>
                        <input type="email" class="form-control" id="email" name="email" maxlength="50" value="<?= e($email) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password (at least 8 characters)</label>
                        <input type="password" class="form-control" id="password" name="password" autocomplete="new-password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="confirm">Confirm password</label>
                        <input type="password" class="form-control" id="confirm" name="confirm" autocomplete="new-password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Create account</button>
                </form>
            </div>
        </div>
        <p class="text-center mt-3 small">Already registered? <a href="<?= e(url('login.php')) ?>">Log in</a></p>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>

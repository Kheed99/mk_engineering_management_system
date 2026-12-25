<?php
// Staff: add and list customers.
require __DIR__ . '/../includes/init.php';
require_role(['staff', 'admin']);

$pageTitle = 'Customers';
$activeNav = 'customers';

$errors = [];
$v = ['name' => '', 'phone' => '', 'email' => '', 'address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($v as $key => $_) {
        $v[$key] = trim($_POST[$key] ?? '');
    }

    if ($v['name'] === '' || mb_strlen($v['name']) > 100) {
        $errors[] = 'Customer name is required (up to 100 characters).';
    }
    if ($v['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $v['phone'])) {
        $errors[] = 'The phone number looks invalid.';
    }
    if ($v['email'] !== '' && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'The email address looks invalid.';
    }
    if ($v['email'] !== '') {
        $dup = $pdo->prepare("SELECT 1 FROM Clients WHERE email = ?");
        $dup->execute([$v['email']]);
        if ($dup->fetchColumn()) {
            $errors[] = 'A customer with that email already exists.';
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare("INSERT INTO Clients (name, email, phone, address) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $v['name'],
            $v['email'] !== '' ? $v['email'] : null,
            $v['phone'] !== '' ? $v['phone'] : null,
            $v['address'] !== '' ? $v['address'] : null,
        ]);
        flash('Customer added.');
        redirect('staff/customers.php');
    }
}

$clients = $pdo->query("SELECT * FROM Clients ORDER BY client_id DESC LIMIT 200")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-title"><h3>Customers</h3></div>

<div class="row g-3">
    <div class="col-lg-4">
        <form method="post" class="card card-body p-4">
            <h5>Add a customer</h5>
            <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label">Full name</label>
                <input type="text" name="name" class="form-control" maxlength="100" value="<?= e($v['name']) ?>" required></div>
            <div class="mb-3"><label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-control" maxlength="20" value="<?= e($v['phone']) ?>"></div>
            <div class="mb-3"><label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" maxlength="100" value="<?= e($v['email']) ?>"></div>
            <div class="mb-3"><label class="form-label">Address</label>
                <input type="text" name="address" class="form-control" maxlength="150" value="<?= e($v['address']) ?>"></div>
            <button class="btn btn-primary">Save customer</button>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="card"><div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead><tr><th>Name</th><th>Phone</th><th>Email</th><th>Address</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($clients as $c): ?>
                        <tr>
                            <td><?= e($c['name']) ?></td>
                            <td><?= e($c['phone']) ?></td>
                            <td><?= e($c['email']) ?></td>
                            <td><?= e($c['address']) ?></td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-primary"
                                href="<?= e(url('staff/create_order.php?client_id=' . (int) $c['client_id'])) ?>">New order</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$clients): ?><tr><td colspan="5" class="text-muted">No customers yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

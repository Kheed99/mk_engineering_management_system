<?php
require __DIR__ . '/../../includes/init.php';
require_role(['admin']);   // only the admin can see or manage staff accounts

$pageTitle = 'Staff Accounts';
$activeNav = 'staff';

$users = $pdo->query("SELECT user_id, name, username, role, email FROM Users WHERE role IN ('admin', 'staff') ORDER BY role, name")->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<div class="page-title">
    <h3>Staff accounts</h3>
    <a href="add.php" class="btn btn-primary">+ Create staff account</a>
</div>

<div class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table table-striped mb-0">
            <thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['name']) ?></td>
                    <td><?= e($u['username']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="badge <?= $u['role'] === 'admin' ? 'text-bg-primary' : 'text-bg-secondary' ?>"><?= e(ucfirst($u['role'])) ?></span></td>
                    <td class="text-end text-nowrap">
                        <?php if ($u['role'] === 'staff'): ?>
                            <a href="edit.php?id=<?= (int) $u['user_id'] ?>" class="btn btn-sm btn-outline-primary">Edit / reset password</a>
                            <form method="post" action="delete.php" class="d-inline"
                                  onsubmit="return confirm('Delete this staff account? They will no longer be able to log in.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $u['user_id'] ?>">
                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        <?php else: ?>
                            <span class="text-muted small">Protected</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div></div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

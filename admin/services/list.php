<?php
// Admin: list of all services.
require __DIR__ . '/../../includes/init.php';
require_role(['admin']);

$pageTitle = 'Services';
$activeNav = 'services';

$services = $pdo->query("SELECT * FROM Services ORDER BY name")->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<div class="page-title">
    <h3>Services</h3>
    <a href="add_service.php" class="btn btn-primary">+ Add service</a>
</div>

<div class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table table-striped mb-0">
            <thead><tr><th></th><th>Name</th><th>Description</th><th class="text-end">Rate</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($services as $s): ?>
                <tr>
                    <td style="width:60px;">
                        <?php if ($img = service_image_url($s['image'])): ?><img src="<?= e($img) ?>" alt="" class="thumb"><?php endif; ?>
                    </td>
                    <td><?= e($s['name']) ?></td>
                    <td><?= e($s['description']) ?></td>
                    <td class="text-end"><?= e(empty($s['unit']) ? money($s['rate']) : money($s['rate']) . ' / ' . $s['unit']) ?></td>
                    <td class="text-end text-nowrap">
                        <a href="edit_service.php?id=<?= (int) $s['service_id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                        <form method="post" action="delete_service.php" class="d-inline"
                              onsubmit="return confirm('Delete this service?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $s['service_id'] ?>">
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$services): ?><tr><td colspan="5" class="text-muted">No services yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div></div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

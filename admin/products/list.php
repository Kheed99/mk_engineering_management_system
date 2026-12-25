<?php
// Admin: list of all products.
require __DIR__ . '/../../includes/init.php';
require_role(['admin']);

$pageTitle = 'Products';
$activeNav = 'products';

$products = $pdo->query("SELECT * FROM Products ORDER BY name")->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<div class="page-title">
    <h3>Products</h3>
    <a href="add_product.php" class="btn btn-primary">+ Add product</a>
</div>

<div class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table table-striped mb-0">
            <thead>
                <tr><th></th><th>Name</th><th>Category</th><th class="text-end">Price</th><th class="text-end">Stock</th><th class="text-end">Reorder level</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td style="width:60px;">
                        <?php if ($img = product_image_url($p['image'])): ?><img src="<?= e($img) ?>" alt="" class="thumb"><?php endif; ?>
                    </td>
                    <td><?= e($p['name']) ?></td>
                    <td><?= e($p['category']) ?></td>
                    <td class="text-end"><?= e(money($p['unit_price'])) ?></td>
                    <td class="text-end">
                        <?php if ($p['quantity_in_stock'] < $p['reorder_level']): ?>
                            <span class="badge badge-low"><?= (int) $p['quantity_in_stock'] ?> (low)</span>
                        <?php else: ?>
                            <?= (int) $p['quantity_in_stock'] ?>
                        <?php endif; ?>
                    </td>
                    <td class="text-end"><?= (int) $p['reorder_level'] ?></td>
                    <td class="text-end text-nowrap">
                        <a href="edit_product.php?id=<?= (int) $p['product_id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                        <form method="post" action="delete_product.php" class="d-inline"
                              onsubmit="return confirm('Delete this product?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $p['product_id'] ?>">
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$products): ?><tr><td colspan="7" class="text-muted">No products yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div></div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

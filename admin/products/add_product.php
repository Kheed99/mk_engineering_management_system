<?php
// Admin: add a product, with an optional photo.
require __DIR__ . '/../../includes/init.php';
require_role(['admin']);

$pageTitle = 'Add Product';
$activeNav = 'products';

$error = '';
$v = ['name' => '', 'category' => '', 'unit_price' => '', 'quantity_in_stock' => '0', 'reorder_level' => '5'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($v as $key => $_) {
        $v[$key] = trim($_POST[$key] ?? '');
    }

    $price   = money_amount($v['unit_price']);
    $stock   = whole_number($v['quantity_in_stock']);
    $reorder = whole_number($v['reorder_level']);

    if ($v['name'] === '' || mb_strlen($v['name']) > 100) {
        $error = 'Product name is required (up to 100 characters).';
    } elseif ($price === null || $stock === null || $reorder === null) {
        $error = 'Price, stock and reorder level must be valid numbers that are not negative.';
    } else {
        try {
            $image = save_uploaded_image($_FILES['image'] ?? [], $v['name']);
            $stmt = $pdo->prepare(
                "INSERT INTO Products (name, category, unit_price, quantity_in_stock, reorder_level, image) VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$v['name'], $v['category'], $price, $stock, $reorder, $image]);
            flash('Product added.');
            redirect('admin/products/list.php');
        } catch (RuntimeException $ex) {
            $error = $ex->getMessage();
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>
<div class="page-title"><h3>Add product</h3></div>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="card card-body p-4 col-lg-6">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Product name</label>
        <input type="text" name="name" class="form-control" maxlength="100" value="<?= e($v['name']) ?>" required></div>
    <div class="mb-3"><label class="form-label">Category</label>
        <input type="text" name="category" class="form-control" maxlength="50" value="<?= e($v['category']) ?>"></div>
    <div class="mb-3"><label class="form-label">Unit price (K)</label>
        <input type="number" step="0.01" min="0" name="unit_price" class="form-control" value="<?= e($v['unit_price']) ?>" required></div>
    <div class="row">
        <div class="col-6 mb-3"><label class="form-label">Quantity in stock</label>
            <input type="number" min="0" name="quantity_in_stock" class="form-control" value="<?= e($v['quantity_in_stock']) ?>" required></div>
        <div class="col-6 mb-3"><label class="form-label">Reorder level</label>
            <input type="number" min="0" name="reorder_level" class="form-control" value="<?= e($v['reorder_level']) ?>"></div>
    </div>
    <div class="mb-3"><label class="form-label">Photo (optional)</label>
        <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">
        <div class="form-text">JPG, PNG or WebP, up to 2 MB.</div></div>
    <div><button class="btn btn-primary">Save product</button> <a href="list.php" class="btn btn-outline-primary">Cancel</a></div>
</form>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

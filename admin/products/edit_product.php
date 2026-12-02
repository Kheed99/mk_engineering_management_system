<?php
require __DIR__ . '/../../includes/init.php';
require_role(['admin']);

$pageTitle = 'Edit Product';
$activeNav = 'products';

$id = whole_number($_GET['id'] ?? '');
$stmt = $pdo->prepare("SELECT * FROM Products WHERE product_id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) {
    flash('Product not found.', 'danger');
    redirect('admin/products/list.php');
}

$error = '';
$v = [
    'name'              => $product['name'],
    'category'          => $product['category'],
    'unit_price'        => $product['unit_price'],
    'quantity_in_stock' => $product['quantity_in_stock'],
    'reorder_level'     => $product['reorder_level'],
];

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
            // A new photo replaces the old one; no file chosen keeps the current photo.
            $image = save_uploaded_image($_FILES['image'] ?? [], $v['name']) ?? $product['image'];
            $stmt = $pdo->prepare(
                "UPDATE Products SET name = ?, category = ?, unit_price = ?, quantity_in_stock = ?, reorder_level = ?, image = ?
                 WHERE product_id = ?"
            );
            $stmt->execute([$v['name'], $v['category'], $price, $stock, $reorder, $image, $id]);
            flash('Product updated.');
            redirect('admin/products/list.php');
        } catch (RuntimeException $ex) {
            $error = $ex->getMessage();
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>
<div class="page-title"><h3>Edit product</h3></div>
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
    <div class="mb-3"><label class="form-label">Photo</label>
        <?php if ($cur = product_image_url($product['image'])): ?>
            <div class="mb-2"><img src="<?= e($cur) ?>" alt="" class="thumb" style="width:80px;height:80px;"> <span class="text-muted small ms-2">Current photo</span></div>
        <?php endif; ?>
        <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">
        <div class="form-text">Choose a file only if you want to replace the photo. JPG, PNG or WebP, up to 2 MB.</div></div>
    <div><button class="btn btn-primary">Update product</button> <a href="list.php" class="btn btn-outline-primary">Cancel</a></div>
</form>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

<?php
// Admin: add a service.
require __DIR__ . '/../../includes/init.php';
require_role(['admin']);

$pageTitle = 'Add Service';
$activeNav = 'services';

$error = '';
$v = ['name' => '', 'description' => '', 'rate' => '', 'unit' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($v as $key => $_) {
        $v[$key] = trim($_POST[$key] ?? '');
    }
    if (!in_array($v['unit'], ['kW', 'm²'], true)) {
        $v['unit'] = '';
    }
    $rate = money_amount($v['rate']);

    if ($v['name'] === '' || mb_strlen($v['name']) > 100) {
        $error = 'Service name is required (up to 100 characters).';
    } elseif ($rate === null) {
        $error = 'Rate must be a valid number that is not negative.';
    } else {
        try {
            $image = save_uploaded_image($_FILES['image'] ?? [], $v['name'], 'services');
            $stmt = $pdo->prepare("INSERT INTO Services (name, description, rate, unit, image) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$v['name'], $v['description'], $rate, $v['unit'] ?: null, $image]);
            flash('Service added.');
            redirect('admin/services/list.php');
        } catch (RuntimeException $ex) {
            $error = $ex->getMessage();
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>
<div class="page-title"><h3>Add service</h3></div>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="card card-body p-4 col-lg-6">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Service name</label>
        <input type="text" name="name" class="form-control" maxlength="100" value="<?= e($v['name']) ?>" required></div>
    <div class="mb-3"><label class="form-label">Description</label>
        <input type="text" name="description" class="form-control" maxlength="255" value="<?= e($v['description']) ?>"></div>
    <div class="mb-3"><label class="form-label">Rate (K per job, or per unit if priced per kW or m²)</label>
        <input type="number" step="0.01" min="0" name="rate" class="form-control" value="<?= e($v['rate']) ?>" required></div>
    <div class="mb-3"><label class="form-label">Priced</label>
        <select name="unit" class="form-select">
            <option value="">Per job (fixed price)</option>
            <option value="kW" <?= $v['unit'] === 'kW' ? 'selected' : '' ?>>Per kW (customer enters the inverter size)</option>
            <option value="m²" <?= $v['unit'] === 'm²' ? 'selected' : '' ?>>Per m² (customer enters the building area)</option>
        </select></div>
    <div class="mb-3"><label class="form-label">Photo (optional)</label>
        <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">
        <div class="form-text">JPG, PNG or WebP, up to 2 MB.</div></div>
    <div><button class="btn btn-primary">Save service</button> <a href="list.php" class="btn btn-outline-primary">Cancel</a></div>
</form>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

<?php
// Public catalogue of products and services.
require __DIR__ . '/includes/init.php';

$pageTitle = 'Products & Services';
$activeNav = 'browse';

$products = $pdo->query(
    "SELECT product_id, name, category, unit_price, quantity_in_stock, image FROM Products ORDER BY category, name"
)->fetchAll();
$services = $pdo->query(
    "SELECT service_id, name, description, rate, image FROM Services ORDER BY name"
)->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h3>Products &amp; Services</h3>
    <input type="search" id="filter" class="form-control" style="max-width: 18rem;" placeholder="Search products and services...">
</div>

<h5 class="mb-3">Products</h5>
<div class="row g-3 mb-4">
    <?php foreach ($products as $p): ?>
        <div class="col-sm-6 col-lg-4 col-xl-3 item" data-search="<?= e(strtolower($p['name'] . ' ' . $p['category'])) ?>">
            <div class="card item-card">
                <?php $img = product_image_url($p['image']); ?>
                <?php if ($img): ?>
                    <img src="<?= e($img) ?>" alt="<?= e($p['name']) ?>" class="item-img" loading="lazy">
                <?php else: ?>
                    <div class="item-img placeholder">No photo yet</div>
                <?php endif; ?>
                <div class="card-body d-flex flex-column">
                    <div class="text-muted small"><?= e($p['category'] ?: 'General') ?></div>
                    <h6 class="mb-2"><?= e($p['name']) ?></h6>
                    <div class="item-price mb-2"><?= e(money($p['unit_price'])) ?></div>
                    <div class="mb-3">
                        <?php if ($p['quantity_in_stock'] > 0): ?>
                            <span class="badge text-bg-success">In stock</span>
                        <?php else: ?>
                            <span class="badge text-bg-secondary">Out of stock</span>
                        <?php endif; ?>
                    </div>
                    <a href="<?= e(url('inquiry.php?item=p-' . (int) $p['product_id'])) ?>"
                       class="btn btn-sm btn-primary mt-auto">Make an inquiry</a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if (!$products): ?><p class="text-muted">No products listed yet.</p><?php endif; ?>
</div>

<h5 class="mb-3">Services</h5>
<div class="row g-3">
    <?php foreach ($services as $s): ?>
        <div class="col-sm-6 col-lg-4 item" data-search="<?= e(strtolower($s['name'] . ' ' . $s['description'])) ?>">
            <div class="card item-card">
                <?php $img = service_image_url($s['image']); ?>
                <?php if ($img): ?>
                    <img src="<?= e($img) ?>" alt="<?= e($s['name']) ?>" class="item-img" loading="lazy">
                <?php else: ?>
                    <div class="item-img placeholder">No photo yet</div>
                <?php endif; ?>
                <div class="card-body d-flex flex-column">
                    <h6 class="mb-1"><?= e($s['name']) ?></h6>
                    <p class="text-muted small"><?= e($s['description']) ?></p>
                    <div class="item-price mb-3">From <?= e(money($s['rate'])) ?></div>
                    <a href="<?= e(url('inquiry.php?item=s-' . (int) $s['service_id'])) ?>"
                       class="btn btn-sm btn-primary mt-auto">Make an inquiry</a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if (!$services): ?><p class="text-muted">No services listed yet.</p><?php endif; ?>
</div>

<script>
document.getElementById('filter').addEventListener('input', function () {
    var q = this.value.trim().toLowerCase();
    document.querySelectorAll('.item').forEach(function (card) {
        card.style.display = card.dataset.search.indexOf(q) === -1 ? 'none' : '';
    });
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>

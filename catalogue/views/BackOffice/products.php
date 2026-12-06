<?php
include __DIR__ . '/partials/top.php';
$products   = $products ?? [];
$lowAlerts  = $lowAlerts ?? [];
$categories = $categories ?? [];
$flash      = $flash ?? null;
?>
<!-- ========== title-wrapper start ========== -->
<div class="page-title">
    <div>
        <span class="kicker">CATALOG MANAGEMENT</span>
        <h1>Products <span>(<?= count($products) ?>)</span></h1>
        <p>All the products of the shop, with their category, price, stock level, and alert threshold.</p>
    </div>
</div>
<!-- ========== title-wrapper end ========== -->

<?php if ($lowAlerts): ?>
    <div class="admin-alert-banner" role="alert">
        <div>
            <strong>⚠ Stock alert: <?= count($lowAlerts) ?> product<?= count($lowAlerts) === 1 ? '' : 's' ?> at or below threshold</strong>
            <p>
                <?php foreach ($lowAlerts as $idx => $al): ?>
                    <?= $idx > 0 ? ' · ' : '' ?>
                    <strong><?= e($al['emoji'] . ' ' . $al['name']) ?></strong>
                    (<?= (int) $al['stock'] <= 0 ? 'Out of stock' : (int) $al['stock'] . ' / threshold ' . (int) $al['low_stock_threshold'] ?>)
                <?php endforeach; ?>
            </p>
        </div>
    </div>
<?php endif; ?>

<!-- ========== form start ========== -->
<div class="panel">
    <div class="panel-head"><h3>New product</h3></div>
    <?php if (!$categories): ?>
        <p>Create a category first in <a href="index.php?action=categories">Categories</a>.</p>
    <?php else: ?>
        <form method="post" action="index.php?action=product-create" class="article-form">
            <?= Security::csrfField() ?>
            <div class="form-two">
                <label>Product name<input name="name" required placeholder="e.g. Repair Hand Cream"></label>
                <label>Category
                    <select name="category_id" required>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <div class="form-two">
                <label>Price (TND)<input name="price" type="number" step="0.001" min="0" required placeholder="19.900"></label>
                <label>Stock<input name="stock" type="number" step="1" min="0" required placeholder="10"></label>
            </div>
            <div class="form-two">
                <label>Low stock alert threshold<input name="low_stock_threshold" type="number" step="1" min="1" value="5" required></label>
                <label>Brand<input name="brand" placeholder="Par'Axis"></label>
            </div>
            <label>Emoji icon<input name="emoji" maxlength="4" placeholder="🧴"></label>
            <label>Description<textarea name="description" rows="3" placeholder="Describe the product…"></textarea></label>
            <button type="submit" class="dark-btn">Add product ↗</button>
        </form>
    <?php endif; ?>
</div>
<!-- ========== form end ========== -->

<!-- ========== tables-wrapper start ========== -->
<div class="panel table-panel">
    <div class="panel-head">
        <h3>All products</h3>
        <input class="table-search" data-search="#productsTable" placeholder="Search…">
    </div>
    <div class="table-scroll">
        <table id="productsTable">
            <thead>
                <tr><th>ID</th><th>PRODUCT</th><th>CATEGORY</th><th>PRICE</th><th>STATUS</th><th>STOCK &amp; THRESHOLD</th><th>ACTIONS</th></tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): $id = (int) $p['id']; [$label, $cls] = $p['stock_status']; ?>
                    <tr>
                        <td><?= $id ?></td>
                        <td><strong><?= e($p['emoji']) ?> <?= e($p['name']) ?></strong><br><small><?= e($p['brand']) ?></small></td>
                        <td><?= e($p['category_name']) ?></td>
                        <td><?= number_format((float) $p['price'], 3) ?> TND</td>
                        <td><span class="status <?= e($cls) ?>"><?= e($label) ?></span></td>
                        <td>
                            <form method="post" action="index.php?action=product-stock" class="stock-inline-form">
                                <?= Security::csrfField() ?>
                                <input type="hidden" name="product_id" value="<?= $id ?>">
                                <label class="sr-only" for="stock-<?= $id ?>">Stock</label>
                                <input id="stock-<?= $id ?>" class="stock-input" type="number" name="stock" min="0" step="1"
                                       value="<?= (int) $p['stock'] ?>" title="Stock quantity">
                                <label class="sr-only" for="thresh-<?= $id ?>">Alert threshold</label>
                                <span class="thresh-sep" title="Alert threshold">min</span>
                                <input id="thresh-<?= $id ?>" class="stock-input small" type="number" name="low_stock_threshold" min="1" step="1"
                                       value="<?= (int) $p['low_stock_threshold'] ?>" title="Low stock threshold">
                                <button type="submit" class="action-btn">Save</button>
                            </form>
                        </td>
                        <td class="row-actions">
                            <form method="post" action="index.php?action=product-delete" onsubmit="return confirm('Delete this product? This cannot be undone.');">
                                <?= Security::csrfField() ?>
                                <input type="hidden" name="product_id" value="<?= $id ?>">
                                <button type="submit" class="action-btn danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$products): ?>
                    <tr><td colspan="7">No products yet. Use the form above to add the first one.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<!-- ========== tables-wrapper end ========== -->

<?php if (!empty($flash)): ?>
    <div class="admin-toast show <?= $flash['error'] ? 'bad' : '' ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php include __DIR__ . '/partials/bottom.php'; ?>

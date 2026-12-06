<?php
include __DIR__ . '/includes/top.php';
$products   = $products ?? [];
$categories = $categories ?? [];
$categoryId = $categoryId ?? 0;
$search     = $search ?? '';
$sort       = $sort ?? 'default';
$sorts      = $sorts ?? ['default' => 'Featured'];
$pageNum    = $pageNum ?? 1;
$totalPages = $totalPages ?? 1;
$totalItems = $totalItems ?? count($products);
$perPage    = $perPage ?? 6;
$flash      = $flash ?? null;

$buildUrl = function ($overrides = []) use ($categoryId, $search, $sort, $pageNum) {
    $params = array_merge([
        'action'   => 'shop',
        'category' => $categoryId ?: null,
        'q'        => $search !== '' ? $search : null,
        'sort'     => $sort !== 'default' ? $sort : null,
        'p'        => $pageNum > 1 ? $pageNum : null,
    ], $overrides);
    $params = array_filter($params, fn($v) => $v !== null && $v !== '');
    return 'index.php?' . http_build_query($params);
};
?>
<main>
    <section class="section wrap">
        <div class="section-heading">
            <div>
                <span class="eyebrow">THE COLLECTION</span>
                <h2>Find your <em>feel-good.</em></h2>
            </div>
            <p>Little things that make a big difference in your everyday routine.<br>Add them to your bag and complete a simulated checkout.</p>
        </div>

        <div class="shop-tools">
            <div class="filters">
                <a class="filter <?= $categoryId ? '' : 'active' ?>" href="<?= e($buildUrl(['category' => null, 'p' => null])) ?>">All products</a>
                <?php foreach ($categories as $id => $name): ?>
                    <a class="filter <?= $categoryId === $id ? 'active' : '' ?>" href="<?= e($buildUrl(['category' => $id, 'p' => null])) ?>"><?= e($name) ?></a>
                <?php endforeach; ?>
            </div>
            <div class="shop-controls">
                <form class="shop-sort" method="get" action="index.php">
                    <input type="hidden" name="action" value="shop">
                    <?php if ($categoryId): ?><input type="hidden" name="category" value="<?= (int) $categoryId ?>"><?php endif; ?>
                    <?php if ($search !== ''): ?><input type="hidden" name="q" value="<?= e($search) ?>"><?php endif; ?>
                    <select class="sort-select" name="sort" onchange="this.form.submit()" aria-label="Sort products">
                        <?php foreach ($sorts as $sk => $sl): ?>
                            <option value="<?= e($sk) ?>" <?= $sort === $sk ? 'selected' : '' ?>><?= e($sl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <form class="shop-search" method="get" action="index.php">
                    <input type="hidden" name="action" value="shop">
                    <?php if ($categoryId): ?><input type="hidden" name="category" value="<?= (int) $categoryId ?>"><?php endif; ?>
                    <?php if ($sort !== 'default'): ?><input type="hidden" name="sort" value="<?= e($sort) ?>"><?php endif; ?>
                    <input class="search" name="q" value="<?= e($search) ?>" placeholder="Search products…" aria-label="Search products">
                </form>
            </div>
        </div>

        <div class="shop-meta-bar">
            <span><?= (int) $totalItems ?> product<?= $totalItems === 1 ? '' : 's' ?> found<?php if ($totalPages > 1): ?> · Page <?= (int) $pageNum ?> of <?= (int) $totalPages ?><?php endif; ?></span>
        </div>

        <div class="product-grid">
            <?php foreach ($products as $p):
                $stock     = (int) $p['stock'];
                $threshold = (int) ($p['low_stock_threshold'] ?? Product::LOW_STOCK);
                $isOut     = $stock <= 0;
                $isLow     = !$isOut && $stock <= $threshold;
            ?>
                <article class="product-card <?= $isOut ? 'is-out' : '' ?>">
                    <!-- Catalog (member 2): the card opens the product page -->
                    <a class="product-link" href="index.php?action=product&amp;id=<?= (int) $p['id'] ?>">
                        <div class="product-image" style="background:<?= e($p['color'] ?: '#e8f1e9') ?>">
                            <span><?= e($p['emoji'] ?: '•') ?></span>
                            <?php if ($isOut): ?>
                                <strong class="stock-pill out">Out of stock</strong>
                            <?php elseif ($isLow): ?>
                                <strong class="stock-pill low">Low stock · <?= $stock ?> left</strong>
                            <?php endif; ?>
                        </div>
                        <div class="product-label"><?= e($categories[(int) $p['category_id']] ?? '') ?></div>
                        <h3><?= e($p['name']) ?></h3>
                        <p class="product-desc"><?= e(mb_strimwidth($p['description'], 0, 70, '…')) ?></p>
                    </a>
                    <div class="product-bottom">
                        <span class="price"><?= money($p['price']) ?></span>
                        <?php if (isAdmin()): ?>
                            <small class="read-only">View only</small>
                        <?php elseif (!$isOut): ?>
                            <!-- Orders (member 3): add one unit to the bag -->
                            <form method="post" action="index.php?action=bag-add" data-ajax-add>
                                <?= Security::csrfField() ?>
                                <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                                <input type="hidden" name="category" value="<?= (int) $categoryId ?>">
                                <input type="hidden" name="q" value="<?= e($search) ?>">
                                <input type="hidden" name="sort" value="<?= e($sort) ?>">
                                <input type="hidden" name="p" value="<?= (int) $pageNum ?>">
                                <button class="add-btn" type="submit" aria-label="Add <?= e($p['name']) ?>">+</button>
                            </form>
                        <?php else: ?>
                            <small class="out">Out of stock</small>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if (!$products): ?>
                <p class="empty-results">No products found. Try another search.</p>
            <?php endif; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="Shop pagination">
                <?php if ($pageNum > 1): ?>
                    <a class="page-btn" href="<?= e($buildUrl(['p' => $pageNum - 1])) ?>">← Previous</a>
                <?php endif; ?>
                <?php for ($pg = 1; $pg <= $totalPages; $pg++): ?>
                    <a class="page-btn <?= $pg === $pageNum ? 'active' : '' ?>" href="<?= e($buildUrl(['p' => $pg > 1 ? $pg : null])) ?>"><?= $pg ?></a>
                <?php endfor; ?>
                <?php if ($pageNum < $totalPages): ?>
                    <a class="page-btn" href="<?= e($buildUrl(['p' => $pageNum + 1])) ?>">Next →</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
</main>

<?php if ($flash): ?>
    <div class="toast show <?= $flash['error'] ? 'bad' : '' ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php include __DIR__ . '/includes/bottom.php'; ?>

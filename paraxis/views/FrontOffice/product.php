<?php
include __DIR__ . '/includes/top.php';
$product         = $product ?? null;
$category        = $category ?? null;
$inBag           = $inBag ?? 0;
$lowStock        = $lowStock ?? 5;
$quizzes         = $quizzes ?? [];
$similarProducts = $similarProducts ?? [];
$reviews         = $reviews ?? [];
$flash           = $flash ?? null;
?>
<main>
    <section class="section wrap">
        <a class="back-link" href="index.php?action=shop">← All products</a>

        <?php if (empty($product)): ?>
            <p class="empty">Select a product from the shop to view its details.</p>
        <?php else:
            $stock = (int) $product['stock'];
            $isOut = $stock <= 0;
            $isLow = !$isOut && $stock <= (int) $lowStock;
        ?>
        <article class="form-card">
            <div class="product-image" style="background:<?= e($product['color'] ?? '#e8f1e9') ?>">
                <span><?= e($product['emoji']) ?></span>
                <?php if ($isOut): ?>
                    <strong class="stock-pill out">Out of stock</strong>
                <?php elseif ($isLow): ?>
                    <strong class="stock-pill low">Low stock · Only <?= $stock ?> left</strong>
                <?php endif; ?>
            </div>
            <div class="product-label"><?= e($category['name'] ?? '') ?></div>
            <h2><?= e($product['name']) ?></h2>
            <small><?= e($product['brand']) ?></small>
            <p class="article-body"><?= nl2br(e($product['description'])) ?></p>
            <div class="product-bottom">
                <span class="price"><?= money($product['price']) ?></span>
                <?php if ($isOut): ?>
                    <span class="badge off">Out of stock</span>
                <?php elseif ($isLow): ?>
                    <span class="badge warn">⚠ Low stock: only <?= $stock ?> left</span>
                <?php else: ?>
                    <span class="badge ok">✓ In stock (<?= $stock ?> available)</span>
                <?php endif; ?>
            </div>

            <!-- Orders and payments (member 3): add to bag from the product page -->
            <div class="product-page-actions">
                <?php if (isAdmin()): ?>
                    <small class="read-only">Admin view: the bag is disabled</small>
                <?php elseif (!$isOut): ?>
                    <form method="post" action="index.php?action=bag-add" data-ajax-add>
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                        <input type="hidden" name="from" value="product">
                        <button class="primary-btn" type="submit">Add to bag</button>
                    </form>
                <?php endif; ?>
                <a class="back-link <?= $inBag > 0 ? '' : 'hidden' ?>" id="inBagLink" href="index.php?action=bag">In your bag: <span><?= (int) $inBag ?></span> → View bag</a>
            </div>

            <!-- New links: Quiz "porte sur" Product, Ticket "concerne" Product -->
            <div class="product-links">
                <?php foreach ($quizzes as $qz): ?>
                    <a class="link-tag" href="index.php?action=quiz-play&amp;id=<?= (int) $qz['id'] ?>"><?= e($qz['emoji']) ?> Quiz: <?= e($qz['title']) ?></a>
                <?php endforeach; ?>
                <?php if (!isAdmin()): ?>
                    <a class="link-tag" href="index.php?action=support&amp;product=<?= (int) $product['id'] ?>">💬 A question about this product?</a>
                <?php endif; ?>
            </div>
        </article>

        <?php if ($reviews): ?>
            <section class="form-card spaced">
                <div class="row">
                    <h3>Customer product reviews (<?= count($reviews) ?>)</h3>
                    <a class="text-link" href="index.php?action=reviews&amp;type=product">All reviews <span>→</span></a>
                </div>
                <?php foreach ($reviews as $r): $stars = max(1, min(5, (int) $r['rating'])); ?>
                    <div class="comment">
                        <div class="row">
                            <strong><?= e($r['reviewer_name']) ?></strong>
                            <span class="stars-display"><?= str_repeat('★', $stars) . str_repeat('☆', 5 - $stars) ?></span>
                        </div>
                        <small><?= e(fmtDate($r['created_at'])) ?></small>
                        <p><?= nl2br(e($r['comment'])) ?></p>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <?php if ($similarProducts): ?>
            <section class="spaced">
                <div class="section-heading">
                    <div>
                        <span class="eyebrow">YOU MIGHT ALSO LIKE</span>
                        <h2>Similar <em><?= e(strtolower($category['name'] ?? 'products')) ?>.</em></h2>
                    </div>
                    <a class="text-link" href="index.php?action=shop&amp;category=<?= (int) $product['category_id'] ?>">See all in <?= e($category['name'] ?? 'category') ?> <span>→</span></a>
                </div>
                <div class="product-grid">
                    <?php foreach ($similarProducts as $sp):
                        $spStock = (int) $sp['stock'];
                        $spThresh = (int) ($sp['low_stock_threshold'] ?? Product::LOW_STOCK);
                        $spOut = $spStock <= 0;
                        $spLow = !$spOut && $spStock <= $spThresh;
                    ?>
                        <article class="product-card <?= $spOut ? 'is-out' : '' ?>">
                            <a class="product-link" href="index.php?action=product&amp;id=<?= (int) $sp['id'] ?>">
                                <div class="product-image" style="background:<?= e($sp['color'] ?: '#e8f1e9') ?>">
                                    <span><?= e($sp['emoji'] ?: '•') ?></span>
                                    <?php if ($spOut): ?>
                                        <strong class="stock-pill out">Out of stock</strong>
                                    <?php elseif ($spLow): ?>
                                        <strong class="stock-pill low">Low stock · <?= $spStock ?> left</strong>
                                    <?php endif; ?>
                                </div>
                                <div class="product-label"><?= e($category['name'] ?? '') ?></div>
                                <h3><?= e($sp['name']) ?></h3>
                                <p class="product-desc"><?= e(mb_strimwidth($sp['description'], 0, 70, '…')) ?></p>
                            </a>
                            <div class="product-bottom">
                                <span class="price"><?= money($sp['price']) ?></span>
                                <?php if (isAdmin()): ?>
                                    <small class="read-only">View only</small>
                                <?php elseif (!$spOut): ?>
                                    <form method="post" action="index.php?action=bag-add" data-ajax-add>
                                        <?= Security::csrfField() ?>
                                        <input type="hidden" name="product_id" value="<?= (int) $sp['id'] ?>">
                                        <input type="hidden" name="from" value="product">
                                        <button class="add-btn" type="submit" aria-label="Add <?= e($sp['name']) ?>">+</button>
                                    </form>
                                <?php else: ?>
                                    <small class="out">Out of stock</small>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
        <?php endif; ?>
    </section>
</main>

<?php if ($flash): ?>
    <div class="toast show <?= $flash['error'] ? 'bad' : '' ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php include __DIR__ . '/includes/bottom.php'; ?>

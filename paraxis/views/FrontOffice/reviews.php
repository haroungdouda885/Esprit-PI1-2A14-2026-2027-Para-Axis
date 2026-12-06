<?php
include __DIR__ . '/includes/top.php';
$reviews = $reviews ?? [];
$target  = $target ?? 'all';
$stats   = ($stats ?? []) + ['total' => 0, 'avg_all' => 0, 'avg_support' => 0, 'avg_product' => 0, 'cnt_support' => 0, 'cnt_product' => 0];
$dist    = $dist ?? [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$flash   = $flash ?? null;
?>
<main>
  <section class="section wrap">
    <div class="section-heading">
      <div>
        <span class="eyebrow">VERIFIED FEEDBACK</span>
        <h2>Customer <em>reviews.</em></h2>
      </div>
      <p>Ratings collected after support ticket closure for both our support team and our products.</p>
    </div>

    <div class="reviews-summary">
      <div class="form-card review-score-box">
        <span class="eyebrow">OVERALL RATING</span>
        <div class="review-big-score"><?= number_format((float) $stats['avg_all'], 1) ?> <small>/ 5</small></div>
        <div class="stars-display"><?= str_repeat('★', (int) round($stats['avg_all'])) . str_repeat('☆', max(0, 5 - (int) round($stats['avg_all']))) ?></div>
        <small><?= (int) $stats['total'] ?> verified review<?= $stats['total'] === 1 ? '' : 's' ?></small>
      </div>

      <div class="form-card review-breakdown">
        <?php for ($s = 5; $s >= 1; $s--): $cnt = $dist[$s] ?? 0; $pct = $stats['total'] > 0 ? round($cnt / $stats['total'] * 100) : 0; ?>
          <div class="dist-row">
            <span><?= $s ?> ★</span>
            <div class="dist-bar"><i style="width:<?= $pct ?>%"></i></div>
            <small><?= $cnt ?></small>
          </div>
        <?php endfor; ?>
      </div>

      <div class="form-card review-split">
        <div>
          <span class="eyebrow">SUPPORT TEAM</span>
          <strong>★ <?= number_format((float) $stats['avg_support'], 1) ?></strong>
          <small><?= (int) $stats['cnt_support'] ?> review<?= $stats['cnt_support'] === 1 ? '' : 's' ?></small>
        </div>
        <div>
          <span class="eyebrow">PRODUCTS</span>
          <strong>★ <?= number_format((float) $stats['avg_product'], 1) ?></strong>
          <small><?= (int) $stats['cnt_product'] ?> review<?= $stats['cnt_product'] === 1 ? '' : 's' ?></small>
        </div>
      </div>
    </div>

    <div class="toolbar">
      <div class="filters">
        <a class="filter <?= $target === 'all' ? 'active' : '' ?>" href="index.php?action=reviews">All reviews (<?= (int) $stats['total'] ?>)</a>
        <a class="filter <?= $target === 'support' ? 'active' : '' ?>" href="index.php?action=reviews&amp;type=support">Support (<?= (int) $stats['cnt_support'] ?>)</a>
        <a class="filter <?= $target === 'product' ? 'active' : '' ?>" href="index.php?action=reviews&amp;type=product">Products (<?= (int) $stats['cnt_product'] ?>)</a>
      </div>
      <div class="toolbar-right">
        <a class="text-link" href="index.php?action=support">Need help? Open a ticket <span>→</span></a>
      </div>
    </div>

    <div class="card-grid">
      <?php foreach ($reviews as $r): $stars = max(1, min(5, (int) $r['rating'])); ?>
        <article class="card review-card">
          <div class="row">
            <span class="stars-display" aria-label="<?= $stars ?> out of 5 stars"><?= str_repeat('★', $stars) . str_repeat('☆', 5 - $stars) ?></span>
            <span class="badge <?= $r['target_type'] === 'product' ? 'ok' : '' ?>">
              <?= $r['target_type'] === 'product' ? '🧴 Product' : '💬 Support' ?>
            </span>
          </div>
          <p class="review-comment">“<?= e($r['comment']) ?>”</p>
          <?php if (!empty($r['product'])): ?>
            <a class="link-tag" href="index.php?action=product&amp;id=<?= (int) $r['product']['id'] ?>">
              <?= e($r['product']['emoji'] . ' ' . $r['product']['name']) ?>
            </a>
          <?php endif; ?>
          <small class="review-author"><?= e($r['reviewer_name']) ?> · <?= e(fmtDate($r['created_at'])) ?></small>
        </article>
      <?php endforeach; ?>
    </div>
    <?php if (!$reviews): ?>
      <div class="empty-box">No customer reviews for this category yet.</div>
    <?php endif; ?>
  </section>
</main>

<?php if ($flash): ?>
  <div class="toast show <?= $flash['error'] ? 'bad' : '' ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php include __DIR__ . '/includes/bottom.php'; ?>

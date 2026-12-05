<?php
include __DIR__ . '/includes/top.php';
$articles = $articles ?? [];
?>
<main>
    <section class="section wrap">
        <div class="section-heading">
            <div>
                <span class="eyebrow">HEALTH ADVICE</span>
                <h2>Tips from our <em>pharmacists.</em></h2>
            </div>
            <p>Read, learn and share your thoughts.</p>
        </div>

        <div class="card-grid">
            <?php foreach ($articles as $a): ?>
                <a class="card" href="index.php?action=article&amp;id=<?= (int) $a['id'] ?>">
                    <div class="row">
                        <div class="card-emoji"><?= e($a['emoji']) ?></div>
                        <span class="badge">⏱ <?= (int) $a['reading_time'] ?> min read</span>
                    </div>
                    <h3><?= e($a['title']) ?></h3>
                    <p><?= e(mb_strimwidth($a['content'], 0, 110, '…')) ?></p>
                    <small><?= e($a['author']) ?> · 👁 <?= (int) $a['views'] ?> views · <?= e(fmtDate($a['created_at'])) ?></small>
                </a>
            <?php endforeach; ?>
        </div>
        <?php if (!$articles): ?>
            <p class="empty">No article published yet.</p>
        <?php endif; ?>
    </section>
</main>
<?php include __DIR__ . '/includes/bottom.php'; ?>

<?php
include __DIR__ . '/includes/top.php';
$mostRead = $mostRead ?? [];
?>
<main>
    <!-- Hero -->
    <section class="hero">
        <div class="wrap hero-grid">
            <div class="hero-copy">
                <span class="eyebrow"><i></i> CARE THAT FEELS LIKE YOU</span>
                <h1>Your daily dose of <em>well-being</em>.</h1>
                <p>Thoughtful essentials for skincare, haircare and everyday health.<br>
                   Discover products that make caring for yourself feel simple.</p>
                <div class="hero-actions">
                    <a class="primary-btn" href="index.php?action=shop">Explore products <b>↗</b></a>
                    <a class="text-link" href="index.php?action=health-advice">Pharmacist advice <span>→</span></a>
                </div>
                <div class="hero-proof">
                    <div class="avatars"><span>✿</span><span>◡</span><span>✦</span></div>
                    <strong>Everyday care, made easy.</strong>
                </div>
            </div>

            <div class="hero-visual" aria-hidden="true">
                <span class="orb orb-one"></span>
                <span class="orb orb-two"></span>
                <span class="ritual-badge">YOUR<br>CARE<br>RITUAL</span>
                <div class="hero-product">
                    <div class="bottle">P<small>PURE CARE</small></div>
                    <div class="jar"></div>
                    <span class="leaf leaf-a">✿</span>
                    <span class="leaf leaf-b">✧</span>
                </div>
                <div class="floating-note">
                    <span>✦</span>
                    <div><strong>Feel good</strong><small>Every single day</small></div>
                </div>
            </div>
        </div>
    </section>

    <?php if ($mostRead): ?>
    <!-- Most read health advice -->
    <section class="section wrap">
        <div class="section-heading">
            <div>
                <span class="eyebrow">MOST READ ADVICE</span>
                <h2>Popular pharmacist <em>tips.</em></h2>
            </div>
            <p>Our most read wellness guides.<br><a class="text-link" href="index.php?action=health-advice">Browse all articles <span>→</span></a></p>
        </div>

        <div class="card-grid">
            <?php foreach ($mostRead as $idx => $a): ?>
                <a class="card" href="index.php?action=article&amp;id=<?= (int) $a['id'] ?>">
                    <div class="row">
                        <div class="card-emoji"><?= e($a['emoji']) ?></div>
                        <span class="badge ok">#<?= $idx + 1 ?> Most read</span>
                    </div>
                    <h3><?= e($a['title']) ?></h3>
                    <p><?= e(mb_strimwidth($a['content'], 0, 115, '…')) ?></p>
                    <small class="article-meta-line">
                        ⏱ <?= (int) $a['reading_time'] ?> min read · 👁 <?= (int) $a['views'] ?> views
                    </small>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/bottom.php'; ?>

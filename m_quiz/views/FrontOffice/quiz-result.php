<?php
include __DIR__ . '/includes/top.php';
$quiz         = $quiz ?? ['id' => 0, 'emoji' => '🩺', 'title' => 'Health Quiz'];
$score        = $score ?? 0;
$total        = $total ?? count($results ?? []);
$percentage   = $percentage ?? 0;
$badge        = $badge ?? ['label' => 'Beginner', 'emoji' => '🌱', 'key' => 'beginner'];
$timeSpent    = $timeSpent ?? 0;
$results      = $results ?? [];
$product      = $product ?? null;
$recProducts  = $recProducts ?? [];
$recArticles  = $recArticles ?? [];
$personalBest = $personalBest ?? null;
$isNewBest    = $isNewBest ?? false;
$attemptsUsed = $attemptsUsed ?? 1;
$maxAttempts  = $maxAttempts ?? 0;
$leaderboard  = $leaderboard ?? [];
?>
<main>
    <section class="section wrap">
        <a class="back-link" href="index.php?action=quiz">← All quizzes</a>

        <div class="narrow">
            <div class="form-card">
                <div class="row">
                    <div class="card-emoji"><?= e($quiz['emoji']) ?></div>
                    <span class="quiz-tier-badge tier-<?= e($badge['key']) ?>"><?= e($badge['emoji'] . ' ' . $badge['label']) ?></span>
                </div>
                <h2>Your score: <?= (int) $score ?> / <?= (int) $total ?> (<?= number_format((float) $percentage, 0) ?>%)</h2>
                <small>
                    <?= e($quiz['title']) ?> · Completed in <?= (int) $timeSpent ?>s
                    <?php if ($isNewBest): ?> · <strong class="ok">🎉 New personal best!</strong><?php endif; ?>
                </small>

                <?php if ($personalBest): ?>
                    <div class="payment-test">
                        <strong>Personal best:</strong> <?= (int) $personalBest['score'] ?> / <?= (int) $personalBest['total_questions'] ?>
                        (<?= number_format((float) $personalBest['percentage'], 0) ?>%) · Badge: <strong><?= e($personalBest['badge_label']) ?></strong>
                        <?php if ($maxAttempts > 0): ?> · Attempts used: <?= (int) $attemptsUsed ?> / <?= (int) $maxAttempts ?><?php endif; ?>
                    </div>
                <?php endif; ?>

                <ul class="result">
                    <?php foreach ($results as $r): ?>
                        <li class="<?= $r['ok'] ? 'good' : 'bad' ?>">
                            <?= e($r['question']) ?> —
                            <?= $r['ok'] ? '✓ Correct' : (!empty($r['timedOut']) ? '⏱ Time up · Answer: ' : '✗ Answer: ') . e($r['answer']) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if ($maxAttempts === 0 || $attemptsUsed < $maxAttempts): ?>
                    <p><a class="back-link" href="index.php?action=quiz-play&amp;id=<?= (int) $quiz['id'] ?>">↻ Try again (<?= $maxAttempts > 0 ? ($maxAttempts - $attemptsUsed) . ' left' : 'unlimited' ?>)</a></p>
                <?php else: ?>
                    <p><small class="muted-note">Attempt limit reached (<?= (int) $attemptsUsed ?>/<?= (int) $maxAttempts ?>).</small></p>
                <?php endif; ?>
            </div>

            <?php if ($recProducts || $recArticles): ?>
                <div class="form-card">
                    <span class="eyebrow">PERSONALIZED RECOMMENDATIONS</span>
                    <h3>Suggested for you based on your missed answers</h3>
                    <?php if ($recProducts): ?>
                        <div class="rec-grid">
                            <?php foreach ($recProducts as $rp): ?>
                                <div class="rec-card">
                                    <strong><?= e($rp['emoji'] . ' ' . $rp['name']) ?></strong>
                                    <small><?= money($rp['price']) ?> · Helpful for: “<?= e(mb_strimwidth($rp['reasons'][0] ?? '', 0, 70, '…')) ?>”</small>
                                    <a class="link-tag" href="index.php?action=product&amp;id=<?= (int) $rp['id'] ?>">View product →</a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($recArticles): ?>
                        <div class="rec-grid">
                            <?php foreach ($recArticles as $ra): ?>
                                <div class="rec-card">
                                    <strong><?= e($ra['emoji'] . ' ' . $ra['title']) ?></strong>
                                    <small>⏱ <?= (int) $ra['reading_time'] ?> min read · Related to: “<?= e(mb_strimwidth($ra['reasons'][0] ?? '', 0, 70, '…')) ?>”</small>
                                    <a class="link-tag" href="index.php?action=article&amp;id=<?= (int) $ra['id'] ?>">Read health advice →</a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php elseif (!empty($product)): ?>
                <div class="form-card">
                    <p class="quiz-product">Perfect score! This quiz is linked to <strong><?= e($product['emoji'] . ' ' . $product['name']) ?></strong>.
                        <a class="link-tag" href="index.php?action=product&amp;id=<?= (int) $product['id'] ?>">See the product →</a></p>
                </div>
            <?php endif; ?>

            <?php if ($leaderboard): ?>
                <div class="form-card">
                    <h3>🏆 Top scores on this quiz</h3>
                    <ol class="rank-list">
                        <?php foreach ($leaderboard as $idx => $row): ?>
                            <li>
                                <span class="rank-num">#<?= $idx + 1 ?></span>
                                <div>
                                    <strong><?= e($row['player_name']) ?></strong>
                                    <small><?= e($row['badge']['emoji'] . ' ' . $row['badge']['label']) ?></small>
                                </div>
                                <strong><?= (int) $row['score'] ?>/<?= (int) $row['total_questions'] ?> · <?= (int) $row['time_spent'] ?>s</strong>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php include __DIR__ . '/includes/bottom.php'; ?>

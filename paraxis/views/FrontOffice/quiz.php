<?php
include __DIR__ . '/includes/top.php';
$quizzes     = $quizzes ?? [];
$leaderboard = $leaderboard ?? [];
$user        = $user ?? null;
$flash       = $flash ?? null;
?>
<main>
    <section class="section wrap">
        <div class="section-heading">
            <div>
                <span class="eyebrow">HEALTH QUIZ</span>
                <h2>Test your <em>knowledge.</em></h2>
            </div>
            <p>Short timed quizzes to earn badges, beat the leaderboard, and get tailored recommendations.</p>
        </div>

        <div class="card-grid">
            <?php foreach ($quizzes as $q):
                $maxAtt  = (int) ($q['max_attempts'] ?? 0);
                $usedAtt = (int) ($q['attempts_used'] ?? 0);
                $tpq     = (int) ($q['time_per_question'] ?? 0);
                $best    = $q['personal_best'] ?? null;
            ?>
                <a class="card" href="index.php?action=quiz-play&amp;id=<?= (int) $q['id'] ?>">
                    <div class="row">
                        <div class="card-emoji"><?= e($q['emoji']) ?></div>
                        <?php if ($best): ?>
                            <span class="badge ok">Best: <?= (int) $best['score'] ?>/<?= (int) $best['total_questions'] ?> · <?= e($best['badge_label']) ?></span>
                        <?php elseif ($tpq > 0): ?>
                            <span class="badge">⏱ <?= $tpq ?>s / q</span>
                        <?php endif; ?>
                    </div>
                    <h3><?= e($q['title']) ?></h3>
                    <p><?= e(mb_strimwidth($q['description'], 0, 110, '…')) ?></p>
                    <small>
                        <?= e($q['category']) ?> · <?= (int) $q['question_count'] ?> question<?= $q['question_count'] == 1 ? '' : 's' ?>
                        <?php if ($maxAtt > 0): ?>
                            · Attempts: <?= $usedAtt ?> / <?= $maxAtt ?>
                        <?php endif; ?>
                    </small>
                    <?php if ($q['product']): ?><span class="link-tag">About: <?= e($q['product']['emoji'] . ' ' . $q['product']['name']) ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
        <?php if (!$quizzes): ?>
            <p class="empty">No quiz available yet.</p>
        <?php endif; ?>

        <?php if ($leaderboard): ?>
            <section class="donation-wall spaced">
                <h3>🏆 Health Quiz Leaderboard</h3>
                <div class="order-table-wrap">
                    <table class="tbl">
                        <thead>
                            <tr><th>RANK</th><th>PLAYER</th><th>QUIZ</th><th>SCORE</th><th>BADGE</th><th>TIME</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($leaderboard as $idx => $row): ?>
                                <tr>
                                    <td><strong>#<?= $idx + 1 ?></strong></td>
                                    <td><?= e($row['player_name']) ?></td>
                                    <td><?= e(($row['quiz_emoji'] ?? '🧠') . ' ' . $row['quiz_title']) ?></td>
                                    <td><strong><?= (int) $row['score'] ?> / <?= (int) $row['total_questions'] ?></strong> (<?= number_format((float) $row['percentage'], 0) ?>%)</td>
                                    <td><span class="badge ok"><?= e($row['badge_label']) ?></span></td>
                                    <td><?= (int) $row['time_spent'] ?>s</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    </section>
</main>
<?php if ($flash): ?>
    <div class="toast show <?= $flash['error'] ? 'bad' : '' ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php include __DIR__ . '/includes/bottom.php'; ?>

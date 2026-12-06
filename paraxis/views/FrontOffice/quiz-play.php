<?php
include __DIR__ . '/includes/top.php';
$quiz         = $quiz ?? ['id' => 0, 'emoji' => '🩺', 'title' => 'Health Quiz', 'category' => '', 'max_attempts' => 3, 'time_per_question' => 30];
$questions    = $questions ?? [];
$user         = $user ?? null;
$attemptsUsed = $attemptsUsed ?? 0;
$maxAttempts  = $maxAttempts ?? 0;
$limitReached = $limitReached ?? false;
$personalBest = $personalBest ?? null;
$leaderboard  = $leaderboard ?? [];
$tpq          = (int) ($quiz['time_per_question'] ?? 0);
?>
<main>
    <section class="section wrap">
        <a class="back-link" href="index.php?action=quiz">← All quizzes</a>

        <?php if (!$questions): ?>
            <p class="empty">This quiz has no questions yet.</p>
        <?php elseif ($limitReached): ?>
            <div class="form-card narrow">
                <div class="card-emoji"><?= e($quiz['emoji']) ?></div>
                <h2>Attempt limit reached</h2>
                <p>You have already used all <strong><?= (int) $maxAttempts ?></strong> attempts for <strong><?= e($quiz['title']) ?></strong>.</p>
                <?php if ($personalBest): ?>
                    <div class="payment-test">
                        <strong>Your personal best:</strong> <?= (int) $personalBest['score'] ?> / <?= (int) $personalBest['total_questions'] ?>
                        (<?= number_format((float) $personalBest['percentage'], 0) ?>%) · Badge: <strong><?= e($personalBest['badge_label']) ?></strong>
                    </div>
                <?php endif; ?>
                <?php if ($leaderboard): ?>
                    <h3>Quiz Leaderboard</h3>
                    <ol class="rank-list">
                        <?php foreach ($leaderboard as $idx => $row): ?>
                            <li>
                                <span class="rank-num">#<?= $idx + 1 ?></span>
                                <div><strong><?= e($row['player_name']) ?></strong> <small><?= e($row['badge']['emoji'] . ' ' . $row['badge']['label']) ?></small></div>
                                <strong><?= (int) $row['score'] ?>/<?= (int) $row['total_questions'] ?> (<?= (int) $row['time_spent'] ?>s)</strong>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
                <p><a class="primary-btn" href="index.php?action=quiz">Browse other quizzes ↗</a></p>
            </div>
        <?php else: ?>
            <form class="form-card narrow" id="quizForm" method="post" action="index.php?action=quiz-submit" data-tpq="<?= $tpq ?>">
                <?= Security::csrfField() ?>
                <input type="hidden" name="quiz_id" value="<?= (int) $quiz['id'] ?>">
                <input type="hidden" name="time_spent" id="quizTimeSpent" value="0">

                <div class="row">
                    <div class="card-emoji"><?= e($quiz['emoji']) ?></div>
                    <div class="quiz-meta-badges">
                        <?php if ($maxAttempts > 0 && !isAdmin()): ?>
                            <span class="badge">Attempt <?= (int) ($attemptsUsed + 1) ?> / <?= (int) $maxAttempts ?></span>
                        <?php endif; ?>
                        <?php if ($tpq > 0): ?>
                            <span class="badge warn" id="quizTimerBadge">⏱ <strong id="quizTimerSec"><?= $tpq ?></strong>s</span>
                        <?php endif; ?>
                    </div>
                </div>

                <h2><?= e($quiz['title']) ?></h2>
                <small><?= e($quiz['category']) ?> · <?= count($questions) ?> question<?= count($questions) == 1 ? '' : 's' ?>
                    <?php if ($personalBest): ?> · Your best: <strong><?= (int) $personalBest['score'] ?>/<?= (int) $personalBest['total_questions'] ?></strong> (<?= e($personalBest['badge_label']) ?>)<?php endif; ?>
                </small>

                <?php if (!$user && !isAdmin()): ?>
                    <label>Your name for the leaderboard (optional)
                        <input name="player_name" maxlength="100" placeholder="e.g. Amine B. (or leave blank for Guest)">
                    </label>
                <?php endif; ?>

                <?php if ($tpq > 0 && !isAdmin()): ?>
                    <div class="quiz-progress-wrap">
                        <div class="seats"><i id="quizTimerBar" style="width:100%"></i></div>
                        <small id="quizStepLabel">Question 1 of <?= count($questions) ?></small>
                    </div>
                <?php endif; ?>

                <div id="quizQuestionsWrap">
                <?php foreach ($questions as $i => $q): ?>
                    <fieldset class="quiz-step" data-step="<?= $i ?>">
                        <legend><?= $i + 1 ?>. <?= e($q['question']) ?></legend>
                        <?php foreach (['a', 'b', 'c'] as $o): ?>
                            <label class="opt">
                                <input type="radio" name="answers[<?= (int) $q['id'] ?>]" value="<?= $o ?>" <?= $tpq === 0 ? 'required' : '' ?>>
                                <?= e($q['option_' . $o]) ?>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>
                <?php endforeach; ?>
                </div>

                <?php if (isAdmin()): ?>
                    <p class="read-only">Admin view: you can read the questions, the quiz cannot be submitted.</p>
                <?php else: ?>
                    <div class="row" id="quizNavRow">
                        <?php if ($tpq > 0 && count($questions) > 1): ?>
                            <button class="primary-btn" type="button" id="quizNextBtn">Next question →</button>
                            <button class="primary-btn hidden" type="submit" id="quizSubmitBtn">See my score ↗</button>
                        <?php else: ?>
                            <button class="primary-btn" type="submit" id="quizSubmitBtn">See my score ↗</button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </section>
</main>
<?php include __DIR__ . '/includes/bottom.php'; ?>

<?php
include __DIR__ . '/partials/top.php';
$quizzes = $quizzes ?? []; $products = $products ?? []; $flash = $flash ?? null;
?>
<!-- ========== title-wrapper start ========== -->
<div class="page-title">
    <div>
        <span class="kicker">HEALTH QUIZ</span>
        <h1>Quizzes <span>(<?= count($quizzes) ?>)</span></h1>
        <p>Configure quizzes, attempt limits, and per-question timers.</p>
    </div>
</div>
<!-- ========== title-wrapper end ========== -->

<!-- ========== form start ========== -->
<div class="panel">
    <div class="panel-head"><h3>New quiz</h3></div>
    <form method="post" action="index.php?action=quiz-create" class="article-form">
        <?= Security::csrfField() ?>
        <div class="form-two">
            <label>Title<input name="title" required placeholder="e.g. Healthy hair in winter"></label>
            <label>Category<input name="category" placeholder="General"></label>
        </div>
        <div class="form-two">
            <label>Emoji<input name="emoji" maxlength="4" placeholder="🧠"></label>
            <label>Product concerned (optional)
                <select name="product_id">
                    <option value="0">— No product —</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int) $p['id'] ?>"><?= e($p['emoji'] . ' ' . $p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <div class="form-two">
            <label>Max attempts per player (0 = unlimited)<input name="max_attempts" type="number" min="0" step="1" value="3"></label>
            <label>Seconds per question (0 = no timer)<input name="time_per_question" type="number" min="0" step="5" value="30"></label>
        </div>
        <div class="form-two">
            <label class="check-label"><input type="checkbox" name="active" value="1" checked> Active now</label>
        </div>
        <label>Description<textarea name="description" rows="3" placeholder="What is this quiz about?"></textarea></label>
        <button type="submit" class="dark-btn">Add quiz ↗</button>
    </form>
</div>
<!-- ========== form end ========== -->

<!-- ========== tables-wrapper start ========== -->
<div class="panel table-panel">
    <div class="panel-head">
        <h3>All quizzes</h3>
        <input class="table-search" data-search="#quizzesTable" placeholder="Search…">
    </div>
    <div class="table-scroll">
        <table id="quizzesTable">
            <thead>
                <tr><th>ID</th><th>TITLE</th><th>CATEGORY</th><th>RULES</th><th>STATUS</th><th>QUESTIONS / ATTEMPTS</th><th>DATE</th><th>ACTIONS</th></tr>
            </thead>
            <tbody>
                <?php foreach ($quizzes as $q): $id = (int) $q['id']; ?>
                    <tr>
                        <td><?= $id ?></td>
                        <td><strong><?= e($q['emoji']) ?> <?= e($q['title']) ?></strong><?= $q['product'] ? '<br><small>' . e($q['product']['emoji'] . ' ' . $q['product']['name']) . '</small>' : '' ?></td>
                        <td><?= e($q['category']) ?></td>
                        <td>
                            <?= (int) $q['max_attempts'] > 0 ? (int) $q['max_attempts'] . ' attempts' : 'Unlimited' ?><br>
                            <small><?= (int) $q['time_per_question'] > 0 ? (int) $q['time_per_question'] . 's / question' : 'No timer' ?></small>
                        </td>
                        <td>
                            <?php if ($q['active']): ?>
                                <span class="status delivered">Active</span>
                            <?php else: ?>
                                <span class="status pending">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td><?= (int) $q['question_count'] ?> Q · <?= (int) ($q['attempt_count'] ?? 0) ?> plays</td>
                        <td><?= e($q['created_at']) ?></td>
                        <td class="row-actions">
                            <form method="post" action="index.php?action=quiz-status">
                                <?= Security::csrfField() ?>
                                <input type="hidden" name="quiz_id" value="<?= $id ?>">
                                <label class="sr-only" for="status-<?= $id ?>">Quiz status</label>
                                <select id="status-<?= $id ?>" name="active" onchange="this.form.submit()">
                                    <option value="1" <?= $q['active'] ? 'selected' : '' ?>>Active</option>
                                    <option value="0" <?= $q['active'] ? '' : 'selected' ?>>Inactive</option>
                                </select>
                            </form>
                            <form method="post" action="index.php?action=quiz-delete" onsubmit="return confirm('Delete this quiz and all its questions? This cannot be undone.');">
                                <?= Security::csrfField() ?>
                                <input type="hidden" name="quiz_id" value="<?= $id ?>">
                                <button type="submit" class="action-btn danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$quizzes): ?>
                    <tr><td colspan="8">No quizzes yet. Use the form above to add the first one.</td></tr>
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

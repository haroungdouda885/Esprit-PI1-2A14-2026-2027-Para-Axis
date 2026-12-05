<?php
include __DIR__ . '/partials/top.php';
$comments     = $comments ?? [];
$statusFilter = $statusFilter ?? '';
$counts       = ($counts ?? []) + ['total' => 0, 'flagged' => 0, 'approved' => 0];
$flash        = $flash ?? null;
?>
<!-- ========== title-wrapper start ========== -->
<div class="page-title">
    <div>
        <span class="kicker">MODERATION</span>
        <h1>Comments <span>(<?= (int) $counts['total'] ?>)</span></h1>
        <p>Comments containing inappropriate language are automatically flagged for review and hidden from articles.</p>
    </div>
</div>
<!-- ========== title-wrapper end ========== -->

<div class="panel ticket-filter-bar">
    <div class="type-tabs">
        <a class="type-tab <?= $statusFilter === '' ? 'active' : '' ?>" href="index.php?action=comments">All <span><?= (int) $counts['total'] ?></span></a>
        <a class="type-tab <?= $statusFilter === 'flagged' ? 'active' : '' ?>" href="index.php?action=comments&amp;status=flagged">Flagged <span><?= (int) $counts['flagged'] ?></span></a>
        <a class="type-tab <?= $statusFilter === 'approved' ? 'active' : '' ?>" href="index.php?action=comments&amp;status=approved">Approved <span><?= (int) $counts['approved'] ?></span></a>
    </div>
    <input class="table-search" data-search="#commentsTable" placeholder="Search…">
</div>

<!-- ========== tables-wrapper start ========== -->
<div class="panel table-panel">
    <div class="panel-head">
        <h3>Moderation queue</h3>
    </div>
    <div class="table-scroll">
        <table id="commentsTable">
            <thead>
                <tr><th>ID</th><th>ARTICLE</th><th>AUTHOR</th><th>COMMENT</th><th>STATUS</th><th>DATE</th><th>ACTIONS</th></tr>
            </thead>
            <tbody>
                <?php foreach ($comments as $c): $id = (int) $c['id']; $isFlagged = ($c['status'] ?? 'approved') === 'flagged'; ?>
                    <tr>
                        <td><?= $id ?></td>
                        <td><?= e($c['article_title']) ?></td>
                        <td><strong><?= e($c['author']) ?></strong></td>
                        <td class="wrap-cell">
                            <?= e($c['content']) ?>
                            <?php if (!empty($c['flagged_reason'])): ?>
                                <br><small class="out"><?= e($c['flagged_reason']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="status <?= $isFlagged ? 'pending' : 'delivered' ?>">
                                <?= $isFlagged ? 'Flagged (hidden)' : 'Approved' ?>
                            </span>
                        </td>
                        <td><?= e($c['created_at']) ?></td>
                        <td class="row-actions">
                            <?php if ($isFlagged): ?>
                                <form method="post" action="index.php?action=comment-mask">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="comment_id" value="<?= $id ?>">
                                    <button type="submit" class="action-btn">Mask &amp; Approve</button>
                                </form>
                                <form method="post" action="index.php?action=comment-approve">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="comment_id" value="<?= $id ?>">
                                    <button type="submit" class="action-btn">Approve</button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="index.php?action=comment-delete" onsubmit="return confirm('Delete this comment? This cannot be undone.');">
                                <?= Security::csrfField() ?>
                                <input type="hidden" name="comment_id" value="<?= $id ?>">
                                <button type="submit" class="action-btn danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$comments): ?>
                    <tr><td colspan="7">No comments yet.</td></tr>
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

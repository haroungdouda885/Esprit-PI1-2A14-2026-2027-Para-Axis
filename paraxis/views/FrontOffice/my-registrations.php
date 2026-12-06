<?php
include __DIR__ . '/includes/top.php';
$rows = $rows ?? []; $user = $user ?? null; $flash = $flash ?? null;
?>
<main>
    <section class="section wrap">
        <div class="section-heading">
            <div>
                <span class="eyebrow">YOUR EVENTS</span>
                <h2>My <em>registrations.</em></h2>
            </div>
            <p>Follow your registrations and waitlist spots,<br>and cancel one if your plans change.</p>
        </div>
        <a class="back-link" href="index.php?action=events">← Back to events</a>

        <?php if (!$user): ?>
            <div class="empty-box">Please <a href="index.php?action=login&amp;next=my-registrations">log in</a> to see your registrations.</div>
        <?php elseif (!$rows): ?>
            <div class="empty-box">You have no registration yet. <a href="index.php?action=events">Browse the events</a>.</div>
        <?php else: ?>
            <div class="my-table">
                <table class="tbl">
                    <thead>
                        <tr><th>EVENT</th><th>DATE</th><th>LOCATION</th><th>STATUS</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r):
                            $on   = $r['status'] === 'registered';
                            $wait = $r['status'] === 'waitlist';
                        ?>
                            <tr>
                                <td><strong><?= e($r['event']['title']) ?></strong></td>
                                <td><?= e(fmtDate($r['event']['event_date'])) ?> (<?= (int) ($r['event']['duration'] ?? 90) ?> min)</td>
                                <td><?= e($r['event']['location']) ?></td>
                                <td>
                                    <?php if ($on): ?>
                                        <span class="badge ok">Registered</span>
                                    <?php elseif ($wait): ?>
                                        <span class="badge warn">Waitlist #<?= (int) ($r['waitlistPos'] ?? 1) ?></span>
                                    <?php else: ?>
                                        <span class="badge off">Cancelled</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (($on || $wait) && !$r['past']): ?>
                                        <form method="post" action="index.php?action=registration-cancel" onsubmit="return confirm('Cancel this registration?<?= $on ? ' Your seat will be offered to the waitlist.' : '' ?>');">
                                            <?= Security::csrfField() ?>
                                            <input type="hidden" name="registration_id" value="<?= (int) $r['id'] ?>">
                                            <button type="submit" class="cancel-btn"><?= $wait ? 'Leave waitlist' : 'Cancel registration' ?></button>
                                        </form>
                                    <?php elseif ($on): ?>
                                        <small>Finished</small>
                                    <?php elseif (!$r['past']): ?>
                                        <a class="link-btn" href="index.php?action=events">Register again</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php if ($flash): ?>
    <div class="toast show <?= $flash['error'] ? 'bad' : '' ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php include __DIR__ . '/includes/bottom.php'; ?>

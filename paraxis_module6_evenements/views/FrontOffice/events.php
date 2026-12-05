<?php
include __DIR__ . '/includes/top.php';
$events = $events ?? []; $filter = $filter ?? 'upcoming'; $q = $q ?? ''; $user = $user ?? null; $flash = $flash ?? null;
?>
<main>
    <section class="section wrap">
        <div class="section-heading">
            <div>
                <span class="eyebrow">EVENTS &amp; WORKSHOPS</span>
                <h2>Learn, meet, <em>feel better.</em></h2>
            </div>
            <p>Free consultations and small workshops<br>with our pharmacists.</p>
        </div>

        <div class="toolbar">
            <div class="filters">
                <?php foreach (['upcoming' => 'Upcoming', 'past' => 'Past', 'all' => 'All events'] as $key => $label): ?>
                    <a class="filter <?= $filter === $key ? 'active' : '' ?>"
                       href="index.php?action=events&amp;filter=<?= $key ?><?= $q !== '' ? '&amp;q=' . urlencode($q) : '' ?>"><?= $label ?></a>
                <?php endforeach; ?>
            </div>
            <div class="toolbar-right">
                <?php if (!isAdmin()): ?><a class="text-link" href="index.php?action=my-registrations">My registrations <span>→</span></a><?php endif; ?>
                <form method="get" action="index.php">
                    <input type="hidden" name="action" value="events">
                    <input type="hidden" name="filter" value="<?= e($filter) ?>">
                    <input class="search" name="q" value="<?= e($q) ?>" placeholder="Search events..." aria-label="Search events">
                </form>
            </div>
        </div>

        <div class="product-grid event-grid">
            <?php foreach ($events as $ev): $id = (int) $ev['id']; $cap = (int) $ev['capacity']; ?>
                <article class="product-card event-card">
                    <div class="product-image" style="background:<?= e($ev['color']) ?>"><span><?= e($ev['emoji']) ?></span></div>
                    <div class="event-date"><?= e(fmtDate($ev['event_date'])) ?> · <?= (int) ($ev['duration_minutes'] ?? 90) ?> min</div>
                    <h3><?= e($ev['title']) ?></h3>
                    <p class="product-desc"><?= e($ev['description']) ?></p>
                    <div class="event-meta">📍 <?= e($ev['location']) ?></div>
                    <?php foreach ($ev['articles'] as $art): ?>
                        <a class="link-tag" href="index.php?action=article&amp;id=<?= (int) $art['id'] ?>">📖 <?= e($art['title']) ?></a>
                    <?php endforeach; ?>
                    <div class="seats <?= $ev['full'] ? 'full' : '' ?>"><i style="width:<?= min(100, (int) round($ev['taken'] / max(1, $cap) * 100)) ?>%"></i></div>
                    <div class="seat-text">
                        <span><?= $ev['taken'] ?> / <?= $cap ?> seats taken</span>
                        <span>
                            <?php if ($ev['full']): ?>
                                Full<?= !empty($ev['waitlist']) ? ' · ' . (int) $ev['waitlist'] . ' on waitlist' : '' ?>
                            <?php else: ?>
                                <?= ($cap - $ev['taken']) ?> left
                            <?php endif; ?>
                        </span>
                    </div>
                    <?php if (!empty($ev['conflict'])): ?>
                        <small class="out" style="display:block;margin-top:6px;">⏰ Overlaps with “<?= e($ev['conflict']['title']) ?>”</small>
                    <?php endif; ?>
                    <div class="product-bottom">
                        <?php if ($ev['past']): ?>
                            <small class="out">Event finished</small>
                        <?php elseif ($ev['isMine']): ?>
                            <span class="badge ok">✓ You are registered</span>
                        <?php elseif (!empty($ev['onWaitlist'])): ?>
                            <span class="badge warn">⏳ On waitlist (#<?= (int) $ev['waitlistPos'] ?>)</span>
                        <?php elseif (isAdmin()): ?>
                            <small class="read-only">View only</small>
                        <?php elseif (!empty($ev['conflict'])): ?>
                            <span class="badge off">Schedule conflict</span>
                        <?php elseif (!$user): ?>
                            <a class="primary-btn" href="index.php?action=login&amp;next=events"><?= $ev['full'] ? 'Join waitlist' : 'Register' ?> <b>↗</b></a>
                        <?php else: ?>
                            <button type="button" class="primary-btn <?= $ev['full'] ? 'waitlist-btn' : '' ?>"
                                    data-register="<?= $id ?>"
                                    data-title="<?= e($ev['title']) ?>"
                                    data-when="<?= e(fmtDate($ev['event_date']) . ' · ' . $ev['location']) ?>"
                                    data-full="<?= $ev['full'] ? '1' : '0' ?>">
                                <?= $ev['full'] ? 'Join waitlist <b>↗</b>' : 'Register <b>↗</b>' ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if (!$events): ?>
                <div class="empty-results">No events found. Try another filter or search.</div>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php if ($user && !isAdmin()): ?>
    <!-- Registration / Waitlist form (opened by the "Register" / "Join waitlist" buttons) -->
    <div class="modal-back" id="regModal">
        <form class="modal-box" method="post" action="index.php?action=event-register">
            <?= Security::csrfField() ?>
            <input type="hidden" name="event_id" id="regEvent">
            <div class="row"><h3 id="regModalTitle">Register to an event</h3><button type="button" id="regClose" class="link-btn">✕</button></div>
            <p class="reg-event"><strong id="regTitle"></strong><br><small id="regWhen"></small></p>
            <p class="payment-test hidden" id="regWaitNote">This event is currently full. Joining the waitlist will automatically confirm and email you if a participant cancels.</p>
            <label>Full name<input name="name" required minlength="2" value="<?= e($user['name']) ?>"></label>
            <label>Email address<input name="email" type="email" required value="<?= e($user['email']) ?>"></label>
            <label>Phone<input name="phone" type="tel" required placeholder="e.g. 22 123 456"></label>
            <button class="primary-btn" type="submit" id="regSubmitBtn">Confirm registration ↗</button>
        </form>
    </div>
<?php endif; ?>

<?php if ($flash): ?>
    <div class="toast show <?= $flash['error'] ? 'bad' : '' ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php include __DIR__ . '/includes/bottom.php'; ?>

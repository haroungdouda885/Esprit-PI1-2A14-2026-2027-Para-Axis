<?php
include __DIR__ . '/includes/top.php';
$associations    = $associations ?? [];
$topAssociations = $topAssociations ?? [];
$topDonors       = $topDonors ?? [];
$category        = $category ?? 0;
$categories      = $categories ?? [];
$q               = $q ?? '';
$user            = $user ?? null;
$products        = $products ?? [];
$latest          = $latest ?? [];
$flash           = $flash ?? null;
?>
<main>
    <section class="section wrap">
        <div class="section-heading">
            <div>
                <span class="eyebrow">DONATIONS &amp; ASSOCIATIONS</span>
                <h2>Give a little, <em>care a lot.</em></h2>
            </div>
            <p>Support our partner associations<br>with money or care products.</p>
        </div>

        <div class="toolbar">
            <div class="filters">
                <a class="filter <?= $category === 0 ? 'active' : '' ?>" href="index.php?action=donations<?= $q !== '' ? '&amp;q=' . urlencode($q) : '' ?>">All causes</a>
                <?php foreach ($categories as $c): ?>
                    <a class="filter <?= $category === (int) $c['id'] ? 'active' : '' ?>"
                       href="index.php?action=donations&amp;category=<?= (int) $c['id'] ?><?= $q !== '' ? '&amp;q=' . urlencode($q) : '' ?>"><?= e(($c['emoji'] ?? '') . ' ' . $c['name']) ?></a>
                <?php endforeach; ?>
            </div>
            <div class="toolbar-right">
                <?php if (!isAdmin()): ?><a class="text-link" href="index.php?action=my-donations">My donations <span>→</span></a><?php endif; ?>
                <form method="get" action="index.php">
                    <input type="hidden" name="action" value="donations">
                    <input type="hidden" name="category" value="<?= $category ?>">
                    <input class="search" name="q" value="<?= e($q) ?>" placeholder="Search associations..." aria-label="Search associations">
                </form>
            </div>
        </div>

        <div class="product-grid event-grid">
            <?php foreach ($associations as $a):
                $id   = (int) $a['id'];
                $pct  = (int) ($a['progress_pct'] ?? 0);
                $goal = (float) ($a['goal_amount'] ?? 1000);
            ?>
                <article class="product-card event-card">
                    <div class="product-image" style="background:<?= e($a['color']) ?>">
                        <?php if (!empty($a['logo'])): ?>
                            <img class="assoc-logo" src="<?= e($a['logo']) ?>" alt="<?= e($a['name']) ?>">
                        <?php else: ?>
                            <span><?= e($a['emoji']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="event-date"><?= e($a['category_name']) ?></div>
                    <h3><?= e($a['name']) ?></h3>
                    <p class="product-desc"><?= e($a['description']) ?></p>
                    <div class="event-meta">📍 <?= e($a['address']) ?></div>

                    <div class="goal-wrap">
                        <div class="seats"><i style="width:<?= $pct ?>%"></i></div>
                        <div class="seat-text">
                            <span><strong><?= number_format($a['received'], 0) ?> / <?= number_format($goal, 0) ?> DT</strong> (<?= $pct ?>%)</span>
                            <span><?= $a['count'] ?> donation<?= $a['count'] === 1 ? '' : 's' ?></span>
                        </div>
                    </div>

                    <div class="product-bottom">
                        <?php if (isAdmin()): ?>
                            <small class="read-only">View only</small>
                        <?php elseif (!$user): ?>
                            <a class="primary-btn" href="index.php?action=login&amp;next=donations">Donate <b>↗</b></a>
                        <?php else: ?>
                            <button type="button" class="primary-btn" data-donate="<?= $id ?>" data-name="<?= e($a['name']) ?>"
                                    data-cause="<?= e($a['category_name']) ?>">Donate <b>↗</b></button>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if (!$associations): ?>
                <div class="empty-results">No association found. Try another cause or search.</div>
            <?php endif; ?>
        </div>

        <!-- Leaderboards: Top Associations & Most Generous Donors -->
        <?php if ($topAssociations || $topDonors): ?>
            <div class="leaderboard-grid">
                <?php if ($topAssociations): ?>
                    <div class="donation-wall">
                        <h3>🏆 Top supported associations</h3>
                        <ol class="rank-list">
                            <?php foreach ($topAssociations as $idx => $ta):
                                $taGoal = max(1.0, (float) ($ta['goal_amount'] ?? 1000));
                                $taRecv = (float) ($ta['total_received'] ?? 0);
                                $taPct  = min(100, (int) round($taRecv / $taGoal * 100));
                            ?>
                                <li>
                                    <span class="rank-num">#<?= $idx + 1 ?></span>
                                    <div>
                                        <strong><?= e(($ta['category_emoji'] ?? '🤝') . ' ' . $ta['name']) ?></strong>
                                        <small><?= number_format($taRecv, 2) ?> / <?= number_format($taGoal, 0) ?> DT (<?= $taPct ?>%)</small>
                                    </div>
                                    <span class="badge ok"><?= (int) $ta['donation_count'] ?> gift<?= (int) $ta['donation_count'] === 1 ? '' : 's' ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                <?php endif; ?>

                <?php if ($topDonors): ?>
                    <div class="donation-wall">
                        <h3>💛 Most generous donors</h3>
                        <ol class="rank-list">
                            <?php foreach ($topDonors as $idx => $td): ?>
                                <li>
                                    <span class="rank-num">#<?= $idx + 1 ?></span>
                                    <div>
                                        <strong><?= e($td['public_name']) ?></strong>
                                        <?php if (!empty($td['is_anonymous'])): ?><span class="badge">Anonymous</span><?php endif; ?>
                                        <small><?= (int) $td['gift_count'] ?> contribution<?= (int) $td['gift_count'] === 1 ? '' : 's' ?></small>
                                    </div>
                                    <strong class="rank-amount"><?= number_format((float) $td['total_given'], 2) ?> DT</strong>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($latest): ?>
            <div class="donation-wall">
                <h3>Latest donations</h3>
                <ul>
                    <?php foreach ($latest as $d): ?>
                        <li>
                            <strong><?= e($d['public_name']) ?></strong>
                            gave <?= $d['type'] === 'money' ? number_format((float) $d['amount'], 2) . ' DT' : 'care products' ?>
                            to <strong><?= e($d['association']) ?></strong>
                            <small><?= e(fmtDate($d['created_at'])) ?></small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php if ($user && !isAdmin()): ?>
    <!-- Donation form (opened by the "Donate" buttons) -->
    <div class="modal-back" id="donModal">
        <form class="modal-box donation-box" method="post" action="index.php?action=donate">
            <?= Security::csrfField() ?>
            <input type="hidden" name="association_id" id="donAssoc">
            <div class="row"><h3>Make a donation</h3><button type="button" id="donClose" class="link-btn">✕</button></div>
            <p class="reg-event"><strong id="donName"></strong><br><small id="donCause"></small></p>

            <div class="type-switch">
                <label><input type="radio" name="type" value="money" checked> 💰 Money</label>
                <label><input type="radio" name="type" value="product"> 🧴 Products</label>
            </div>

            <div data-part="money">
                <label>Amount (DT)<input name="amount" type="number" min="1" max="10000" step="0.5" value="20"></label>
            </div>
            <div data-part="product" hidden>
                <p class="hint">Choose the products and the quantity. We deliver them to the association.</p>
                <div class="give-list">
                    <?php foreach ($products as $p): ?>
                        <label class="give-line">
                            <span><?= e($p['emoji']) ?> <?= e($p['name']) ?><small><?= number_format((float) $p['price'], 2) ?> DT · <?= (int) $p['stock'] ?> in stock</small></span>
                            <input type="number" name="qty[<?= (int) $p['id'] ?>]" min="0" max="<?= (int) $p['stock'] ?>" value="0" data-price="<?= (float) $p['price'] ?>">
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="give-total">Value: <strong id="donTotal">0.00</strong> DT</p>
            </div>

            <div class="form-two-front">
                <label>Full name<input name="donor_name" required minlength="2" value="<?= e($user['name']) ?>"></label>
                <label>Email<input name="donor_email" type="email" required value="<?= e($user['email']) ?>"></label>
            </div>
            <label>Message (optional)<textarea name="message" rows="2" maxlength="500" placeholder="A few words for the association…"></textarea></label>
            <label class="opt"><input type="checkbox" name="anonymous"> Stay anonymous in the public list &amp; leaderboard</label>
            <button class="primary-btn" type="submit">Confirm my donation ↗</button>
        </form>
    </div>
<?php endif; ?>

<?php if ($flash): ?>
    <div class="toast show <?= $flash['error'] ? 'bad' : '' ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php include __DIR__ . '/includes/bottom.php'; ?>

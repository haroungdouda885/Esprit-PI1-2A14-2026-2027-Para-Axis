<?php
include __DIR__ . '/partials/top.php';
$kpis              = $kpis ?? [];
$stockHealth       = $stockHealth ?? ['total' => 0, 'in' => 0, 'low' => 0, 'out' => 0, 'in_pct' => 100, 'low_pct' => 0];
$lowStockProducts  = $lowStockProducts ?? [];
$categoryChart     = $categoryChart ?? [];
$maxCatSale        = $maxCatSale ?? 1;
$recentOrders      = $recentOrders ?? [];
$priorityTickets   = $priorityTickets ?? [];
$autoClosedTickets = $autoClosedTickets ?? 0;
$sentReminders     = $sentReminders ?? 0;
$flash             = $flash ?? null;

$stop1 = $stockHealth['in_pct'];
$stop2 = min(100, $stop1 + $stockHealth['low_pct']);
$donutBg = $stockHealth['total'] > 0
    ? "conic-gradient(#5c9c79 0 {$stop1}%, #e3bd71 {$stop1}% {$stop2}%, #d96b57 {$stop2}% 100%)"
    : "conic-gradient(#e6eae7 0 100%)";
?>
<div class="page-title">
    <div>
        <span class="kicker">WORKSPACE OVERVIEW</span>
        <h1>Dashboard <span>(Live)</span></h1>
        <p>Real-time snapshot of sales, inventory alerts, customer support, donations, advice, quizzes, and events.</p>
    </div>
    <div class="row-actions">
        <a class="dark-btn" href="index.php?action=products">Manage catalog ↗</a>
    </div>
</div>

<?php if ($autoClosedTickets > 0 || $sentReminders > 0): ?>
    <div class="overview-notice">
        <?php if ($autoClosedTickets > 0): ?>
            <span>✓ <?= (int) $autoClosedTickets ?> inactive support ticket(s) (7+ days) auto-closed &amp; review invitation sent.</span>
        <?php endif; ?>
        <?php if ($sentReminders > 0): ?>
            <span>✓ <?= (int) $sentReminders ?> day-before event reminder email(s) dispatched.</span>
        <?php endif; ?>
    </div>
<?php endif; ?>

<!-- ========== Primary KPI cards ========== -->
<div class="stats-grid">
    <article class="stat-card">
        <div class="stat-top"><span>Order revenue</span><i>💳</i></div>
        <strong><?= number_format((float) ($kpis['revenue'] ?? 0), 3) ?> <small>TND</small></strong>
        <div class="stat-foot <?= ($kpis['pending_orders'] ?? 0) > 0 ? 'neutral' : 'positive' ?>">
            <?= (int) ($kpis['total_orders'] ?? 0) ?> orders · <span><?= (int) ($kpis['pending_orders'] ?? 0) ?> pending</span>
        </div>
    </article>

    <article class="stat-card">
        <div class="stat-top"><span>Support tickets</span><i>💬</i></div>
        <strong><?= (int) ($kpis['tickets_open'] ?? 0) ?> <small>open / <?= (int) ($kpis['tickets_total'] ?? 0) ?> total</small></strong>
        <div class="stat-foot neutral">
            <?= (int) ($kpis['tickets_answered'] ?? 0) ?> answered · <?= (int) ($kpis['tickets_closed'] ?? 0) ?> closed
            <?php if (($kpis['reviews_count'] ?? 0) > 0): ?>
                · <span>★ <?= number_format((float) $kpis['reviews_avg'], 1) ?>/5</span>
            <?php endif; ?>
        </div>
    </article>

    <article class="stat-card">
        <div class="stat-top"><span>Solidarity &amp; Donations</span><i>🤝</i></div>
        <strong><?= number_format((float) ($kpis['donations_raised'] ?? 0), 2) ?> <small>DT</small></strong>
        <div class="stat-foot positive">
            <?= (int) ($kpis['active_assocs'] ?? 0) ?> active associations · <span><?= (int) ($kpis['donations_pending'] ?? 0) ?> pending</span>
        </div>
    </article>

    <article class="stat-card">
        <div class="stat-top"><span>Community &amp; Engagement</span><i>✨</i></div>
        <strong><?= (int) ($kpis['total_users'] ?? 0) ?> <small>users</small></strong>
        <div class="stat-foot neutral">
            <?= (int) ($kpis['articles_views'] ?? 0) ?> article views · <?= (int) ($kpis['quiz_attempts'] ?? 0) ?> quiz runs · <?= (int) ($kpis['reg_active'] ?? 0) ?> event seats
        </div>
    </article>
</div>

<!-- ========== Actionable alerts row ========== -->
<div class="overview-alerts-grid">
    <a class="overview-alert-pill <?= count($lowStockProducts) > 0 ? 'warn' : 'ok' ?>" href="index.php?action=products">
        <strong><?= count($lowStockProducts) ?></strong>
        <span>Low / Out-of-stock products</span>
    </a>
    <a class="overview-alert-pill <?= ($kpis['tickets_urgent'] ?? 0) > 0 ? 'danger' : 'ok' ?>" href="index.php?action=admin">
        <strong><?= (int) ($kpis['tickets_urgent'] ?? 0) ?></strong>
        <span>Urgent / High active tickets</span>
    </a>
    <a class="overview-alert-pill <?= ($kpis['flagged_comments'] ?? 0) > 0 ? 'warn' : 'ok' ?>" href="index.php?action=comments">
        <strong><?= (int) ($kpis['flagged_comments'] ?? 0) ?></strong>
        <span>Flagged comments to review</span>
    </a>
    <a class="overview-alert-pill <?= ($kpis['reg_waitlist'] ?? 0) > 0 ? 'info' : 'ok' ?>" href="index.php?action=registrations">
        <strong><?= (int) ($kpis['reg_waitlist'] ?? 0) ?></strong>
        <span>Participants on event waitlist</span>
    </a>
</div>

<!-- ========== Charts & Stock Donut ========== -->
<div class="dashboard-grid">
    <section class="panel">
        <div class="panel-head">
            <div>
                <h3>Sales by product category</h3>
                <p>Cumulative non-cancelled revenue across catalog categories.</p>
            </div>
            <span class="chart-legend"><i></i> Revenue (TND)</span>
        </div>
        <div class="chart">
            <div class="y-labels">
                <span><?= number_format($maxCatSale, 0) ?></span>
                <span><?= number_format($maxCatSale * 0.66, 0) ?></span>
                <span><?= number_format($maxCatSale * 0.33, 0) ?></span>
                <span>0</span>
            </div>
            <div class="chart-bars">
                <?php foreach ($categoryChart as $bar): ?>
                    <div title="<?= e($bar['name'] . ': ' . number_format($bar['sales'], 3) . ' TND (' . $bar['units'] . ' sold)') ?>">
                        <i style="--bar-height:<?= (int) $bar['height'] ?>%"></i>
                        <small><?= e($bar['emoji'] . ' ' . $bar['name']) ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="panel inventory-panel">
        <div class="panel-head">
            <div>
                <h3>Inventory health</h3>
                <p>Based on each product's stock alert threshold.</p>
            </div>
            <a class="view-all" href="index.php?action=products">View all →</a>
        </div>
        <div class="donut-wrap">
            <div class="donut" style="background:<?= e($donutBg) ?>">
                <div>
                    <strong><?= (int) $stockHealth['total'] ?></strong>
                    <small>Products</small>
                </div>
            </div>
            <div class="legend">
                <span><i class="dot in"></i> In stock <b><?= (int) $stockHealth['in'] ?></b></span>
                <span><i class="dot low"></i> Low stock <b><?= (int) $stockHealth['low'] ?></b></span>
                <span><i class="dot out" style="background:#d96b57"></i> Out of stock <b><?= (int) $stockHealth['out'] ?></b></span>
            </div>
        </div>
        <?php if ($lowStockProducts): ?>
            <div class="stock-alert">
                <strong>⚠ Stock alert:</strong>
                <?= count($lowStockProducts) ?> product<?= count($lowStockProducts) === 1 ? '' : 's' ?> below threshold:
                <?php
                $names = array_map(fn($p) => e($p['name']) . ' (' . (int) $p['stock'] . ')', array_slice($lowStockProducts, 0, 4));
                echo implode(', ', $names);
                if (count($lowStockProducts) > 4) {
                    echo ' +' . (count($lowStockProducts) - 4) . ' more';
                }
                ?>.
                <a href="index.php?action=products" style="font-weight:700;text-decoration:underline;margin-left:4px;">Restock →</a>
            </div>
        <?php else: ?>
            <div class="stock-alert" style="background:#e8f5ec;color:#2f6f4c;">
                <strong>✓ All healthy:</strong> Every product is above its minimum stock threshold.
            </div>
        <?php endif; ?>
    </section>
</div>

<!-- ========== Recent Tables ========== -->
<div class="overview-tables-grid">
    <div class="panel table-panel">
        <div class="panel-head">
            <div>
                <h3>Recent orders</h3>
                <p>Latest customer orders and statuses.</p>
            </div>
            <a class="view-all" href="index.php?action=orders">All orders →</a>
        </div>
        <div class="table-scroll">
            <table>
                <thead>
                    <tr><th>ORDER</th><th>CUSTOMER</th><th>TOTAL</th><th>STATUS</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $o): ?>
                        <tr>
                            <td><strong>#<?= (int) $o['id'] ?></strong></td>
                            <td><?= e($o['customer_name']) ?><br><small><?= e($o['customer_email']) ?></small></td>
                            <td><strong><?= money($o['total']) ?></strong></td>
                            <td><span class="status <?= e($o['status']) ?>"><?= e(ucfirst($o['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$recentOrders): ?>
                        <tr><td colspan="4">No orders yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel table-panel">
        <div class="panel-head">
            <div>
                <h3>Active support queue</h3>
                <p>Sorted by automatic priority (Urgent → Low).</p>
            </div>
            <a class="view-all" href="index.php?action=admin">Open support →</a>
        </div>
        <div class="table-scroll">
            <table>
                <thead>
                    <tr><th>TICKET</th><th>PRIORITY</th><th>STATUS</th><th>CUSTOMER</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($priorityTickets as $t): ?>
                        <tr>
                            <td class="wrap-cell"><strong>#<?= (int) $t['id'] ?> · <?= e($t['subject']) ?></strong></td>
                            <td><span class="prio-badge prio-<?= e($t['priority']) ?>"><?= e(ucfirst($t['priority'])) ?></span></td>
                            <td><span class="status <?= $t['status'] === 'answered' ? 'delivered' : 'pending' ?>"><?= e(ucfirst($t['status'])) ?></span></td>
                            <td><?= e($t['customer_name']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$priorityTickets): ?>
                        <tr><td colspan="4">No active tickets in the queue.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ========== Module quick links ========== -->
<div class="overview-modules-grid">
    <a class="overview-module-card" href="index.php?action=articles">
        <span class="kicker">HEALTH ADVICE</span>
        <strong><?= (int) ($kpis['articles_pub'] ?? 0) ?> published articles</strong>
        <small><?= (int) ($kpis['articles_views'] ?? 0) ?> total views · <?= (int) ($kpis['flagged_comments'] ?? 0) ?> flagged comments</small>
    </a>
    <a class="overview-module-card" href="index.php?action=quizzes">
        <span class="kicker">HEALTH QUIZ</span>
        <strong><?= (int) ($kpis['active_quizzes'] ?? 0) ?> active quizzes</strong>
        <small><?= (int) ($kpis['quiz_attempts'] ?? 0) ?> player attempts recorded</small>
    </a>
    <a class="overview-module-card" href="index.php?action=events-admin">
        <span class="kicker">EVENTS &amp; WORKSHOPS</span>
        <strong><?= (int) ($kpis['upcoming_events'] ?? 0) ?> upcoming events</strong>
        <small><?= (int) ($kpis['reg_active'] ?? 0) ?> registered · <?= (int) ($kpis['reg_waitlist'] ?? 0) ?> waitlisted</small>
    </a>
    <a class="overview-module-card" href="index.php?action=donations-admin">
        <span class="kicker">DONATIONS</span>
        <strong><?= number_format((float) ($kpis['donations_raised'] ?? 0), 2) ?> DT raised</strong>
        <small><?= (int) ($kpis['donations_pending'] ?? 0) ?> donations awaiting confirmation</small>
    </a>
</div>

<?php if ($flash): ?>
    <div class="admin-toast show <?= $flash['error'] ? 'bad' : '' ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php include __DIR__ . '/partials/bottom.php'; ?>

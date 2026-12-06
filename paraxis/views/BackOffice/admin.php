<?php
include __DIR__ . '/partials/top.php';
$tickets        = $tickets ?? [];
$counts         = ($counts ?? []) + ['total' => 0, 'open_cnt' => 0, 'answered_cnt' => 0, 'closed_cnt' => 0, 'auto_closed_cnt' => 0, 'priority_cnt' => 0];
$statusFilter   = $statusFilter ?? '';
$priorityFilter = $priorityFilter ?? '';
$priorities     = $priorities ?? [];
$issueTypes     = $issueTypes ?? [];
$flash          = $flash ?? null;
?>
<div class="page-title">
  <div>
    <span class="kicker">CUSTOMER SUPPORT</span>
    <h1>Support tickets</h1>
    <p>Auto-prioritized by keywords &amp; issue type. Answered tickets with no customer reply for 7 days close automatically &amp; send a review email.</p>
  </div>
  <div class="ticket-total"><?= count($tickets) ?> shown · <?= $counts['total'] ?> total</div>
</div>

<!-- ========== Ticket status counters ========== -->
<div class="stats-grid">
  <article class="stat-card">
    <div class="stat-top"><span>Open tickets</span><i>📩</i></div>
    <strong><?= (int) $counts['open_cnt'] ?></strong>
    <div class="stat-foot neutral">waiting for support reply</div>
  </article>
  <article class="stat-card">
    <div class="stat-top"><span>Answered</span><i>💬</i></div>
    <strong><?= (int) $counts['answered_cnt'] ?></strong>
    <div class="stat-foot positive">auto-closes after 7d idle</div>
  </article>
  <article class="stat-card">
    <div class="stat-top"><span>Closed</span><i>✅</i></div>
    <strong><?= (int) $counts['closed_cnt'] ?></strong>
    <div class="stat-foot neutral"><?= (int) $counts['auto_closed_cnt'] ?> auto-closed</div>
  </article>
  <article class="stat-card">
    <div class="stat-top"><span>Urgent / High active</span><i>🔥</i></div>
    <strong><?= (int) $counts['priority_cnt'] ?></strong>
    <div class="stat-foot neutral">prioritized at top of queue</div>
  </article>
</div>

<!-- ========== Filters ========== -->
<div class="panel ticket-filter-bar">
  <div class="type-tabs">
    <?php foreach (['' => ['All', $counts['total']], 'open' => ['Open', $counts['open_cnt']], 'answered' => ['Answered', $counts['answered_cnt']], 'closed' => ['Closed', $counts['closed_cnt']]] as $k => [$lbl, $c]): ?>
      <a class="type-tab <?= $statusFilter === $k ? 'active' : '' ?>"
         href="index.php?action=admin<?= $k !== '' ? '&amp;status=' . urlencode($k) : '' ?><?= $priorityFilter !== '' ? '&amp;priority=' . urlencode($priorityFilter) : '' ?>">
        <?= e($lbl) ?> <span><?= (int) $c ?></span>
      </a>
    <?php endforeach; ?>
  </div>
  <form method="get" action="index.php" class="filter-form">
    <input type="hidden" name="action" value="admin">
    <?php if ($statusFilter !== ''): ?><input type="hidden" name="status" value="<?= e($statusFilter) ?>"><?php endif; ?>
    <select name="priority" onchange="this.form.submit()" aria-label="Filter by priority">
      <option value="">All priorities</option>
      <?php foreach ($priorities as $pk => $pl): ?>
        <option value="<?= e($pk) ?>" <?= $priorityFilter === $pk ? 'selected' : '' ?>><?= e($pl) ?> priority</option>
      <?php endforeach; ?>
    </select>
  </form>
</div>

<div class="admin-ticket-list">
<?php foreach ($tickets as $t): $ticketId=(int)($t['id'] ?? 0); $replies=$t['replies']; $status=$t['status'] ?? 'open'; $prio = $t['priority'] ?? 'normal'; ?>
  <article class="admin-ticket-card">
    <header class="admin-ticket-head">
      <div class="admin-ticket-identity">
        <span class="ticket-number">#<?= $ticketId ?></span>
        <div>
          <div class="ticket-title-row">
            <h2><?= e($t['subject'] ?? 'Support request') ?></h2>
            <span class="prio-badge prio-<?= e($prio) ?>"><?= e(ucfirst($prio)) ?></span>
            <?php if (!empty($t['auto_closed'])): ?>
              <span class="link-note">Auto-closed (7d)</span>
            <?php endif; ?>
            <?php if (!empty($t['review'])): ?>
              <span class="link-note">★ <?= (int) $t['review']['rating'] ?>/5 (<?= e($t['review']['target_type']) ?>)</span>
            <?php endif; ?>
          </div>
          <p><?= e($t['customer_name'] ?? 'Customer') ?> <span>·</span> <?= e($t['customer_email'] ?? '') ?> <span>·</span> <?= e($issueTypes[$t['issue_type'] ?? 'general'] ?? 'General') ?></p>
          <?php if (!empty($t['product'])): ?><span class="link-note">Product: <?= e($t['product']['emoji'] . ' ' . $t['product']['name']) ?></span><?php endif; ?>
        </div>
      </div>
      <div class="admin-ticket-tools">
        <form method="post" action="index.php?action=ticket-status" class="status-form">
          <?= Security::csrfField() ?>
          <input type="hidden" name="ticket_id" value="<?= $ticketId ?>">
          <label class="sr-only" for="status-<?= $ticketId ?>">Ticket status</label>
          <select id="status-<?= $ticketId ?>" name="status" class="ticket-status-select" onchange="this.form.submit()">
            <option value="open" <?= $status==='open'?'selected':'' ?>>Open</option>
            <option value="answered" <?= $status==='answered'?'selected':'' ?>>Answered</option>
            <option value="closed" <?= $status==='closed'?'selected':'' ?>>Closed (send review email)</option>
          </select>
        </form>
        <form method="post" action="index.php?action=ticket-delete" onsubmit="return confirm('Delete this ticket and its entire conversation? This cannot be undone.');">
          <?= Security::csrfField() ?>
          <input type="hidden" name="ticket_id" value="<?= $ticketId ?>">
          <button type="submit" class="delete-ticket-btn">Delete ticket</button>
        </form>
      </div>
    </header>
    <div class="admin-ticket-body">
      <section class="original-message">
        <div class="message-avatar customer-avatar"><?= e(strtoupper(substr($t['customer_name'] ?? 'C', 0, 1))) ?></div>
        <div class="original-message-content"><div class="message-meta"><strong><?= e($t['customer_name'] ?? 'Customer') ?></strong><span>Original request · <?= e($t['created_at'] ?? '') ?></span></div><p><?= nl2br(e($t['message'] ?? '')) ?></p></div>
      </section>
      <section class="admin-conversation">
        <div class="conversation-heading"><h3>Conversation</h3><span><?= count($replies) ?> repl<?= count($replies)===1?'y':'ies' ?></span></div>
        <div class="admin-chat-thread">
          <?php if (!$replies): ?><div class="conversation-empty">No replies yet. Send the first answer to the customer.</div><?php endif; ?>
          <?php foreach ($replies as $r): $isSupport=($r['author_role'] ?? '')==='admin'; ?>
            <div class="chat-line <?= $isSupport?'from-support':'from-customer' ?>">
              <div class="chat-avatar <?= $isSupport?'support-avatar':'customer-avatar' ?>"><?= $isSupport?'S':'C' ?></div>
              <div class="chat-message-wrap"><div class="chat-message-meta"><strong><?= $isSupport?'Support team':'Customer' ?></strong><span><?= e($r['created_at'] ?? '') ?></span></div><div class="chat-bubble"><?= nl2br(e($r['message'] ?? '')) ?></div></div>
            </div>
          <?php endforeach; ?>
        </div>
        <?php if ($status !== 'closed'): ?>
          <form method="post" action="index.php?action=admin-reply" class="admin-reply-form">
            <?= Security::csrfField() ?>
            <input type="hidden" name="ticket_id" value="<?= $ticketId ?>">
            <label for="admin-reply-<?= $ticketId ?>">Reply to customer</label>
            <div class="admin-reply-compose"><textarea id="admin-reply-<?= $ticketId ?>" name="message" required rows="3" placeholder="Write a helpful response…"></textarea><button type="submit" class="dark-btn">Send reply <span>↗</span></button></div>
          </form>
        <?php else: ?><p class="ticket-closed-note">This ticket is closed<?= !empty($t['auto_closed']) ? ' (auto-closed after 7 days idle)' : '' ?>. Change its status to Open or Answered to reply again.</p><?php endif; ?>
      </section>
    </div>
  </article>
<?php endforeach; ?>
<?php if (!$tickets): ?><div class="empty-ticket-state"><div>✉</div><h2>No support tickets match this filter</h2><p>Customer requests will appear here when they submit a ticket.</p></div><?php endif; ?>
</div>

<?php if (!empty($flash)): ?>
  <div class="admin-toast show <?= $flash['error'] ? 'bad' : '' ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php include __DIR__ . '/partials/bottom.php'; ?>

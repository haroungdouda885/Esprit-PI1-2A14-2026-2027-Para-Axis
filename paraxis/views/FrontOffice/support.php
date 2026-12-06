<?php
include __DIR__ . '/includes/top.php';
$tickets    = $tickets ?? [];
$products   = $products ?? [];
$issueTypes = $issueTypes ?? Ticket::ISSUE_TYPES;
$selected   = $selected ?? 0;
$user       = $user ?? null;
$flash      = $flash ?? null;
?>
<main>
  <section class="section wrap">
    <div class="section-heading">
      <div><span class="eyebrow">CUSTOMER SUPPORT</span><h2>How can we <em>help?</em></h2></div>
      <p>Open a ticket, read the support team's answers, and continue the conversation.<br>
        <a class="text-link" href="index.php?action=reviews">Read verified customer reviews <span>→</span></a>
      </p>
    </div>
    <div class="narrow">
<?php if (isAdmin()): ?>
      <div class="form-card"><p class="read-only">Admin view: customers open their tickets here. Answer them in the back office: <a href="index.php?action=admin">Support tickets ↗</a></p></div>
<?php elseif (!$user): ?>
      <div class="form-card"><p>Please <a href="index.php?action=login&amp;next=support">log in</a> to open a support ticket and follow its answers.</p></div>
<?php else: ?>
      <form class="form-card" method="post" action="index.php?action=create-ticket">
        <?= Security::csrfField() ?>
        <h3>New ticket</h3>
        <div class="form-two-front">
          <label>Issue type
            <select name="issue_type">
              <?php foreach ($issueTypes as $k => $lbl): ?>
                <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Product concerned (optional)
            <select name="product_id">
              <option value="0">— No specific product —</option>
              <?php foreach ($products as $p): ?>
                <option value="<?= (int) $p['id'] ?>" <?= $selected === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['emoji'] . ' ' . $p['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </div>
        <label>Subject<input name="subject" required placeholder="e.g. Refund request or urgent delivery question"></label>
        <label>Describe your issue<textarea name="message" required rows="4" placeholder="Priority is automatically assigned based on your issue type and keywords (e.g. urgent, refund, damaged)…"></textarea></label>
        <button class="primary-btn" type="submit">Submit ticket ↗</button>
      </form>

      <h3>My tickets</h3>
  <?php foreach ($tickets as $t): $id = (int) $t['id']; $replies = $t['replies']; $prio = $t['priority'] ?? 'normal'; ?>
      <div class="form-card">
        <div class="row">
          <strong>#<?= $id ?> · <?= e($t['subject'] ?? 'Support request') ?></strong>
          <div class="ticket-badges">
            <span class="badge prio-<?= e($prio) ?>"><?= e(ucfirst($prio)) ?> priority</span>
            <span class="badge <?= ($t['status'] ?? '') === 'answered' ? 'ok' : (($t['status'] ?? '') === 'closed' ? 'off' : '') ?>"><?= e(ucfirst($t['status'] ?? 'open')) ?></span>
          </div>
        </div>
        <small>Submitted <?= e($t['created_at'] ?? '') ?> · Type: <?= e($issueTypes[$t['issue_type'] ?? 'general'] ?? 'General') ?></small>
        <?php if (!empty($t['product'])): ?>
          <a class="link-tag" href="index.php?action=product&amp;id=<?= (int) $t['product']['id'] ?>"><?= e($t['product']['emoji'] . ' ' . $t['product']['name']) ?></a>
        <?php endif; ?>
        <div class="thread customer"><small>Your message</small><p><?= nl2br(e($t['message'] ?? '')) ?></p></div>

        <h4>Conversation</h4>
    <?php if (!$replies): ?>
        <p><small>No answer from the support team yet. Replies will appear here.</small></p>
    <?php endif; ?>
    <?php foreach ($replies as $r): $fromAdmin = ($r['author_role'] ?? '') === 'admin'; ?>
        <div class="thread <?= $fromAdmin ? 'admin' : 'customer' ?>">
          <small><?= $fromAdmin ? 'Support team' : 'You' ?> · <?= e($r['created_at'] ?? '') ?></small>
          <p><?= nl2br(e($r['message'] ?? '')) ?></p>
        </div>
    <?php endforeach; ?>

    <?php if (($t['status'] ?? 'open') !== 'closed'): ?>
        <?php if (($t['status'] ?? '') === 'answered'): ?>
          <p><small class="muted-note">⏳ Please reply within 7 days if you still need help, otherwise this ticket closes automatically.</small></p>
        <?php endif; ?>
        <form method="post" action="index.php?action=customer-reply">
          <?= Security::csrfField() ?>
          <input type="hidden" name="ticket_id" value="<?= $id ?>">
          <label for="reply-<?= $id ?>">Your reply</label>
          <textarea id="reply-<?= $id ?>" name="message" required rows="2" placeholder="Write a reply to the support team…"></textarea>
          <button class="primary-btn" type="submit">Send reply ↗</button>
        </form>
    <?php else: ?>
        <div class="row">
          <p><small>
            This ticket is closed<?= !empty($t['auto_closed']) ? ' (auto-closed after 7 days without reply)' : '' ?>.
            Create a new ticket if you need more help.
          </small></p>
          <?php if (empty($t['review'])): ?>
            <a class="primary-btn" href="index.php?action=ticket-review&amp;ticket_id=<?= $id ?>">★ Rate support / product ↗</a>
          <?php else: ?>
            <span class="badge ok">✓ Rated <?= (int) $t['review']['rating'] ?>/5 (<?= e($t['review']['target_type']) ?>)</span>
          <?php endif; ?>
        </div>
    <?php endif; ?>
      </div>
  <?php endforeach; ?>

  <?php if (!$tickets): ?>
      <div class="form-card"><p>You haven't submitted any tickets yet. Use the form above to contact our support team.</p></div>
  <?php endif; ?>
<?php endif; ?>
    </div>
  </section>
</main>

<?php if (!empty($flash)): ?>
  <div class="toast show <?= $flash['error'] ? 'bad' : '' ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php include __DIR__ . '/includes/bottom.php'; ?>

<?php
include __DIR__ . '/includes/top.php';
$ticket          = $ticket ?? null;
$token           = $token ?? '';
$alreadyReviewed = $alreadyReviewed ?? false;
$products        = $products ?? [];
$flash           = $flash ?? null;
?>
<main>
  <section class="section wrap">
    <a class="back-link" href="index.php?action=reviews">← View all reviews</a>
    <div class="section-heading">
      <div><span class="eyebrow">YOUR FEEDBACK</span><h2>Rate your <em>experience.</em></h2></div>
      <p>Your ticket was closed — tell us how our support team or product performed.</p>
    </div>

    <div class="narrow">
      <?php if (!$ticket): ?>
        <div class="form-card">
          <h3>Review link unavailable</h3>
          <p>This review invitation is invalid, expired, or belongs to another account. You can browse published reviews or open your support history.</p>
          <p><a class="primary-btn" href="index.php?action=reviews">See customer reviews ↗</a></p>
        </div>
      <?php elseif ($alreadyReviewed): ?>
        <div class="form-card ok-box">
          <h3>Thank you!</h3>
          <p>A review has already been recorded for ticket #<?= (int) $ticket['id'] ?>.</p>
          <p><a class="primary-btn" href="index.php?action=reviews">View customer reviews ↗</a></p>
        </div>
      <?php else: ?>
        <form class="form-card" method="post" action="index.php?action=ticket-review-submit">
          <?= Security::csrfField() ?>
          <input type="hidden" name="token" value="<?= e($token) ?>">
          <input type="hidden" name="ticket_id" value="<?= (int) $ticket['id'] ?>">

          <div class="row">
            <strong>Ticket #<?= (int) $ticket['id'] ?> · <?= e($ticket['subject']) ?></strong>
            <span class="badge ok">Closed</span>
          </div>
          <?php if (!empty($ticket['product_name'])): ?>
            <small>Linked product: <?= e(($ticket['product_emoji'] ?? '🧴') . ' ' . $ticket['product_name']) ?></small>
          <?php endif; ?>

          <label>What would you like to rate?</label>
          <div class="type-switch">
            <label><input type="radio" name="target_type" value="support" checked data-review-target> 💬 Support service</label>
            <label><input type="radio" name="target_type" value="product" <?= !empty($ticket['product_id']) ? '' : '' ?> data-review-target> 🧴 Product quality</label>
          </div>

          <div id="reviewProductWrap" hidden>
            <label>Product reviewed
              <select name="product_id">
                <option value="0">— Choose a product —</option>
                <?php foreach ($products as $p): ?>
                  <option value="<?= (int) $p['id'] ?>" <?= (int) ($ticket['product_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>
                    <?= e($p['emoji'] . ' ' . $p['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </label>
          </div>

          <label>Your rating</label>
          <div class="star-picker" role="radiogroup" aria-label="Star rating">
            <?php for ($s = 5; $s >= 1; $s--): ?>
              <input type="radio" id="star-<?= $s ?>" name="rating" value="<?= $s ?>" <?= $s === 5 ? 'checked' : '' ?>>
              <label for="star-<?= $s ?>" title="<?= $s ?> star<?= $s > 1 ? 's' : '' ?>">★</label>
            <?php endfor; ?>
          </div>

          <label>Your review
            <textarea name="comment" required minlength="5" rows="4" placeholder="Share what went well or what we can improve…"></textarea>
          </label>
          <button class="primary-btn" type="submit">Publish review ↗</button>
        </form>
      <?php endif; ?>
    </div>
  </section>
</main>

<script>
  (function () {
    var radios = document.querySelectorAll('[data-review-target]');
    var wrap = document.getElementById('reviewProductWrap');
    if (!radios.length || !wrap) return;
    var toggle = function () {
      var checked = document.querySelector('[data-review-target]:checked');
      wrap.hidden = !checked || checked.value !== 'product';
    };
    radios.forEach(function (r) { r.addEventListener('change', toggle); });
    toggle();
  })();
</script>

<?php if ($flash): ?>
  <div class="toast show <?= $flash['error'] ? 'bad' : '' ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php include __DIR__ . '/includes/bottom.php'; ?>

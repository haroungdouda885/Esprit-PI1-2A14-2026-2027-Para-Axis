<?php
if (!function_exists('e')) {
    require_once __DIR__ . '/../../../helpers/helpers.php';
}
$pageLabel = function_exists('adminPageLabel') ? adminPageLabel($adminNav ?? [], $currentPage ?? 'overview') : 'Overview';
$lowAlertCount = $sideCounts['products'] ?? 0;
$flaggedCount  = $sideCounts['comments'] ?? 0;
$openTickets   = $sideCounts['admin'] ?? 0;
?>
<!-- ========== header start ========== -->
<header class="topbar">
  <button id="sideToggle" class="side-toggle" aria-label="Toggle sidebar">☰</button>
  <div class="breadcrumb">Back office <span>/</span> <strong><?= e($pageLabel) ?></strong></div>
  <div class="top-right">
    <?php if ($lowAlertCount > 0): ?>
      <a class="topbar-alert" href="index.php?action=products" title="Products below stock threshold">⚠ <?= (int) $lowAlertCount ?> low stock</a>
    <?php endif; ?>
    <?php if ($flaggedCount > 0): ?>
      <a class="topbar-alert" href="index.php?action=comments" title="Auto-moderated comments">🛡 <?= (int) $flaggedCount ?> flagged</a>
    <?php endif; ?>
    <?php if ($openTickets > 0): ?>
      <a class="topbar-alert info" href="index.php?action=admin" title="Active support tickets">💬 <?= (int) $openTickets ?> tickets</a>
    <?php endif; ?>
    <span class="live-status"><i></i> Store online</span>
  </div>
</header>
<!-- ========== header end ========== -->

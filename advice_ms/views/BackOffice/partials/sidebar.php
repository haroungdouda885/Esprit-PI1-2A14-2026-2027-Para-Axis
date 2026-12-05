<?php
if (!function_exists('e')) {
    require_once __DIR__ . '/../../../helpers/helpers.php';
}
if (!class_exists('Database', false)) {
    require_once __DIR__ . '/../../../config/database.php';
}
/**
 * Back-office sidebar.
 * Expects $currentPage and $user (provided by Controller::render()).
 */
$currentPage = $currentPage ?? 'overview';
$user        = $user ?? currentUser();

$adminNav = [
    'WORKSPACE'            => ['overview' => 'Overview'],
    'USERS'                => ['users-admin' => 'Users'],
    'SUPPORT (member 1)'   => ['admin' => 'Support tickets'],
    'CATALOG (member 2)'   => ['categories' => 'Categories', 'products' => 'Products'],
    'SALES (member 3)'     => ['orders' => 'Orders'],
    'DONATIONS (member 3)' => ['associations' => 'Associations', 'donations-admin' => 'Donations'],
    'ADVICE (member 4)'    => ['articles' => 'Articles', 'comments' => 'Comments'],
    'QUIZ (member 5)'      => ['quizzes' => 'Quizzes', 'quiz-questions' => 'Quiz questions'],
    'EVENTS (member 6)'    => ['events-admin' => 'Events', 'registrations' => 'Registrations'],
];

$sideCounts = [];
try {
    $pdo = Database::getConnexion();
    $sideCounts['admin'] = (int) $pdo->query("SELECT COUNT(*) FROM tickets WHERE status <> 'closed'")->fetchColumn();
    $sideCounts['products'] = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE stock <= COALESCE(low_stock_threshold, 5)')->fetchColumn();
    $sideCounts['orders'] = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
    $sideCounts['donations-admin'] = (int) $pdo->query("SELECT COUNT(*) FROM donations WHERE status = 'pending'")->fetchColumn();
    $sideCounts['comments'] = (int) $pdo->query("SELECT COUNT(*) FROM article_comments WHERE status = 'flagged'")->fetchColumn();
} catch (Throwable $e) {
    $sideCounts = [];
}

if (!function_exists('adminActive')) {
    function adminActive($page, $currentPage)
    {
        return $page === $currentPage ? 'active' : '';
    }
}

if (!function_exists('adminPageLabel')) {
    function adminPageLabel($adminNav, $currentPage)
    {
        foreach ($adminNav as $items) {
            if (isset($items[$currentPage])) {
                return $items[$currentPage];
            }
        }
        return 'Overview';
    }
}
?>
<!-- ======== sidebar-nav start =========== -->
<aside class="sidebar" id="sidebar">
  <a class="admin-logo" href="index.php?action=overview"><span>✿</span> Par'Axis</a>
  <nav class="admin-navigation" aria-label="Back office navigation">
    <?php foreach ($adminNav as $group => $items): ?>
      <div class="side-label"><?= e($group) ?></div>
      <?php foreach ($items as $key => $label): $cnt = $sideCounts[$key] ?? 0; ?>
        <a class="side-link <?= adminActive($key, $currentPage) ?>" href="index.php?action=<?= e($key) ?>">
          <b>•</b><?= e($label) ?>
          <?php if ($cnt > 0): ?>
            <span class="side-count <?= $key === 'products' || $key === 'comments' ? 'warn' : '' ?>"><?= (int) $cnt ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-actions">
    <div class="side-label">STORE</div>
    <a class="side-link" href="index.php?action=home"><b>↗</b>View storefront</a>
    <a class="side-link" href="index.php?action=logout"><b>⎋</b>Log out</a>
  </div>
  <div class="sidebar-bottom">
    <div class="admin-avatar">AD</div>
    <div><strong><?= e($user['name'] ?? 'Admin') ?></strong><small>Back office</small></div>
    <span class="online-dot"></span>
  </div>
</aside>
<!-- ======== sidebar-nav end =========== -->

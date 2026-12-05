<?php
if (!function_exists('e')) {
    require_once __DIR__ . '/../../../helpers/helpers.php';
}
/**
 * Front-office navbar.
 * Expects $currentPage, $isAdmin, $user, and $bagCount (provided by Controller::render()).
 */
$currentPage = $currentPage ?? 'home';
$isAdmin     = $isAdmin ?? false;
$user        = $user ?? currentUser();
$bagCount    = $bagCount ?? 0;

$frontNav = [
    'home'          => 'Home',
    'shop'          => 'Shop',
    'health-advice' => 'Health advice',
    'quiz'          => 'Quiz',
    'events'        => 'Events',
    'donations'     => 'Donations',
    'my-orders'     => 'My orders',
    'support'       => 'Support',
    'reviews'       => 'Reviews',
];

if ($isAdmin) {
    unset($frontNav['my-orders']);
}
?>
<!-- Navbar Start -->
<div class="announcement">Free delivery on orders over 100 TND <span>✦</span> Your everyday wellness store</div>
<header class="site-header">
  <div class="wrap nav">
    <a class="logo" href="index.php?action=home"><span class="logo-icon">✿</span> Par'Axis</a>
    <button class="hamburger" id="navToggle" aria-label="Toggle navigation">☰</button>
    <nav id="mainNav" aria-label="Main navigation">
      <?php foreach ($frontNav as $key => $label): ?>
        <a href="index.php?action=<?= e($key) ?>" class="<?= navActive($key, $currentPage) ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="nav-right">
      <?php if (!$isAdmin): ?>
        <a class="cart-btn <?= navActive('bag', $currentPage) ?>" href="index.php?action=bag">Bag <span id="bagCount"><?= (int) $bagCount ?></span></a>
      <?php endif; ?>
      <?php if (!empty($user)): ?>
        <a class="account-link <?= navActive('my-account', $currentPage) ?>" href="index.php?action=my-account">My account</a>
        <a class="account-link" href="index.php?action=logout">Log out</a>
      <?php else: ?>
        <a class="account-link <?= navActive('login', $currentPage) ?>" href="index.php?action=login">Log in</a>
      <?php endif; ?>
      <?php if ($isAdmin): ?>
        <a class="admin-shortcut" href="index.php?action=overview">Back office ↗</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<!-- Navbar End -->
<?php if ($isAdmin): ?>
  <div class="admin-view-bar">👁️ You are viewing the site as an <strong>admin</strong> — read-only: buying, donating, registering and commenting are disabled.
    <a href="index.php?action=overview">Go to the back office ↗</a></div>
<?php endif; ?>

<?php
include __DIR__ . '/../FrontOffice/includes/top.php';
$next = $next ?? 'shop'; $email = $email ?? ''; $error = $error ?? false; $message = $message ?? '';
?>
<main class="auth-wrap">
    <section class="auth-card">
        <div class="auth-mark">✿</div>
        <span class="eyebrow"><i></i> YOUR PAR'AXIS ACCOUNT</span>
        <h1>Welcome back.</h1>
        <p class="auth-intro">Log in as a customer or as an admin (admins are sent to the back office).</p>
        <form class="auth-form" action="index.php?action=login" method="post">
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <?= Security::csrfField() ?>
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" autocomplete="email" value="<?= e($email) ?>">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password">
            <div class="auth-row">
                <label class="check"><input type="checkbox" name="remember" value="1"> Remember me</label>
                <a href="index.php?action=forgot-password">Forgot password?</a>
            </div>
            <?= Security::captchaWidget() ?>
            <button class="primary-btn auth-submit" type="submit">Log in <b>↗</b></button>
        </form>
        <p class="auth-switch">New to Par'Axis? <a href="index.php?action=signup<?= $next !== 'shop' ? '&amp;next=' . e($next) : '' ?>">Create an account</a>.</p>
        <p class="auth-message <?= $error ? 'error' : '' ?>" role="status"><?= e($message) ?></p>
        <a class="auth-back" href="index.php?action=shop">← Back to the shop</a>
    </section>
</main>
<?php include __DIR__ . '/../FrontOffice/includes/bottom.php'; ?>

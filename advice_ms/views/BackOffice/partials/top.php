<?php
if (!function_exists('e')) {
    require_once __DIR__ . '/../../../helpers/helpers.php';
}
if (!class_exists('Security', false)) {
    require_once __DIR__ . '/../../../services/Security.php';
}
$title       = $title ?? "Par'Axis Back office";
$pageTitle   = $pageTitle ?? $title;
$currentPage = $currentPage ?? 'overview';
$user        = $user ?? currentUser();
include __DIR__ . '/head.php';
include __DIR__ . '/sidebar.php';
?>
  <!-- ======== main-wrapper start =========== -->
  <main class="main-area main-wrapper">
    <?php include __DIR__ . '/header.php'; ?>

    <div class="content">

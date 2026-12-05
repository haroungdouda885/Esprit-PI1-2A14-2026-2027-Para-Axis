<?php
if (!function_exists('e')) {
    require_once __DIR__ . '/../../../helpers/helpers.php';
}
if (!class_exists('Security', false)) {
    require_once __DIR__ . '/../../../services/Security.php';
}
$title       = $title ?? "Par'Axis";
$pageTitle   = $pageTitle ?? $title;
$currentPage = $currentPage ?? 'home';
$user        = $user ?? currentUser();
$isAdmin     = $isAdmin ?? isAdmin();
$bagCount    = $bagCount ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include __DIR__ . '/head.php'; ?>
</head>
<body>
  <?php include __DIR__ . '/spinner.php'; ?>
  <?php include __DIR__ . '/navbar.php'; ?>

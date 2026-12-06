<?php if (!function_exists('e')) { require_once __DIR__ . '/../../../helpers/helpers.php'; } ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'Back office') ?></title>

  <!-- ========== All CSS files linkup ========== -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../../../assets/css/admin.css') ?>">
  <link rel="stylesheet" href="assets/css/users-admin.css?v=<?= filemtime(__DIR__ . '/../../../assets/css/users-admin.css') ?>">
</head>
<body>
  <!-- ======== Preloader =========== -->
  <div id="preloader">
    <div class="spinner"></div>
  </div>
  <!-- ======== Preloader =========== -->

<?php
if (!function_exists('e')) {
    require_once __DIR__ . '/../helpers/helpers.php';
}
$title        = $title ?? "Par'Axis Back office";
$pageTitle    = $pageTitle ?? $title;
$currentPage  = $currentPage ?? 'overview';
$content      = $content ?? '';
$extraScripts = $extraScripts ?? '';
include __DIR__ . '/BackOffice/partials/top.php';
echo $content;
include __DIR__ . '/BackOffice/partials/bottom.php';

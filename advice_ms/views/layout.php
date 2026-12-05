<?php
if (!function_exists('e')) {
    require_once __DIR__ . '/../helpers/helpers.php';
}
$title       = $title ?? "Par'Axis";
$pageTitle   = $pageTitle ?? $title;
$currentPage = $currentPage ?? 'home';
$content     = $content ?? '';
$extraScripts = $extraScripts ?? '';
include __DIR__ . '/FrontOffice/includes/top.php';
echo $content;
include __DIR__ . '/FrontOffice/includes/bottom.php';

<?php

require_once __DIR__ . '/OverviewController.php';

/**
 * Legacy fallback controller: delegates 'overview' to OverviewController.
 */
class PlaceholderController extends OverviewController
{
    public function back()
    {
        $this->index();
    }
}

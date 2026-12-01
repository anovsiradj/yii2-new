<?php

declare(strict_types=1);

namespace app\modules\admin\assets;

use yii\bootstrap5\BootstrapAsset;
use yii\bootstrap5\BootstrapPluginAsset;
use yii\web\AssetBundle;
use yii\web\YiiAsset;

/**
 * Admin-module asset bundle (FR-6.1 tier "bundle class", NFR-2.3).
 *
 * Registered only by the admin layout (app/modules/admin/views/layouts/main.php),
 * so the admin assets are never loaded on the public site. Add module CSS/JS by
 * setting $sourcePath/$basePath here (see app\assets\AppAsset for a
 * sourcePath example and FR-6.2/FR-6.3 for the two pipeline tiers).
 */
class AdminAsset extends AssetBundle
{
    /** @var string[] */
    public $depends = [
        BootstrapAsset::class,      // Bootstrap 5 CSS
        BootstrapPluginAsset::class, // Bootstrap 5 JS (navbar collapse, dropdowns, ...)
        // YiiAsset ships yii.js — it is what turns `data-method="post"` links
        // (the Logout link in the admin layout) into a real POST request.
        YiiAsset::class,
    ];
}

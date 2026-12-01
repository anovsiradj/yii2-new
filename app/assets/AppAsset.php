<?php

declare(strict_types=1);

namespace app\assets;

use yii\bootstrap5\BootstrapAsset;
use yii\web\AssetBundle;
use yii\web\YiiAsset;

/**
 * Public-site asset bundle (FR-6.5).
 *
 * Demonstrates tier "source (direct)" of the asset pipeline (FR-6.2):
 * plain files from src/assets/direct/ are PUBLISHED by Yii2 at runtime to
 * public/assets/<hash>/ — no build step required (constraint in 2.4).
 *
 * For build-tool output (Vue/React/SCSS, FR-6.3), create another bundle with
 * `basePath = '@webroot/assets/build'` and `baseUrl = '@web/assets/build'`.
 */
class AppAsset extends AssetBundle
{
    /** @var string|null */
    public $sourcePath = '@src/assets/direct';

    /** @var string[] */
    public $css = [
        'site.css',
    ];

    /** @var string[] */
    public $depends = [
        BootstrapAsset::class, // Bootstrap 5 CSS (FR-6.5)
        // YiiAsset ships yii.js — it is what turns `data-method="post"` links
        // (the Logout link in the layout) into a real POST request. Without it
        // the attribute is inert and the browser follows the link with GET.
        YiiAsset::class,
    ];
}

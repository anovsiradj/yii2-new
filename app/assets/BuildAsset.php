<?php

declare(strict_types=1);

namespace app\assets;

use yii\web\AssetBundle;

/**
 * Built-asset bundle (FR-6.3).
 *
 * Tier "source (build)" of the asset pipeline: the output of a build tool
 * (Vite/webpack/SCSS compiler) is compiled from `src/assets/build/` into
 * `public/assets/build/` and served from there — no publishing, no copy.
 *
 * The bundle therefore uses `basePath`/`baseUrl` instead of `sourcePath`:
 *
 *     vite.config.js -> build.outDir = 'public/assets/build'
 *
 * Usage in a layout:
 *
 *     \app\assets\BuildAsset::register($this);
 *
 * The template ships without a build step (FR-6.3) — register this bundle
 * only after a build tool writes its output into `public/assets/build/`.
 * `public/assets/` stays gitignored (FR-6.4), so the compiled files are
 * produced on deploy, never committed.
 */
class BuildAsset extends AssetBundle
{
    /** @var string path to the compiled directory, relative to the web root */
    public $basePath = '@webroot/assets/build';

    /** @var string URL of the compiled directory */
    public $baseUrl = '@web/assets/build';

    /** @var string[] */
    public $css = [
        'app.css',
    ];

    /** @var string[] */
    public $js = [
        'app.js',
    ];
}

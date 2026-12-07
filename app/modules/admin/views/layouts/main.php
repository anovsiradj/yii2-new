<?php

declare(strict_types=1);

use app\modules\admin\assets\AdminAsset;
use yii\bootstrap5\Html;
use yii\bootstrap5\Nav;
use yii\bootstrap5\NavBar;

/** @var yii\web\View $this */
?>
<?php $this->beginPage() ?>
<?php // NFR-2: admin assets are registered ONLY here — never on the public site.
AdminAsset::register($this); ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php $this->registerCsrfMetaTags() ?>
    <title><?= Html::encode($this->title ?: 'Admin — ' . Yii::$app->name) ?></title>
    <?php $this->head() ?>
</head>
<body class="bg-light">
<?php $this->beginBody() ?>

<?php
NavBar::begin([
    'brandLabel' => 'Admin — ' . Yii::$app->name,
    'brandUrl' => ['/admin/default/index'],
    'options' => ['class' => 'navbar-expand-md navbar-dark bg-dark'],
]);
echo Nav::widget([
    'options' => ['class' => 'navbar-nav me-auto mb-2 mb-md-0'],
    'items' => [
        // Link back to the PUBLIC site — the admin realm is a separate module,
        // the home page stays in the public realm (/site/index).
        ['label' => 'Home', 'url' => ['/site/index']],
        ['label' => 'Dashboard', 'url' => ['/admin/default/index']],
        [
            'label' => 'Logout (' . Html::encode(Yii::$app->user->identity?->username ?? 'guest') . ')',
            'url' => ['/admin/default/logout'],
            'linkOptions' => ['data-method' => 'post'],
            'visible' => !Yii::$app->user->isGuest,
        ],
    ],
]);
NavBar::end();
?>

<main class="container py-4" role="main">
    <?= $content ?>
</main>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>

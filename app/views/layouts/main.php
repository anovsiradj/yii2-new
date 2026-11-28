<?php

declare(strict_types=1);

use app\assets\AppAsset;
use yii\bootstrap5\Alert;
use yii\bootstrap5\Html;
use yii\bootstrap5\Nav;
use yii\bootstrap5\NavBar;

/** @var yii\web\View $this */
?>
<?php $this->beginPage() ?>
<?php AppAsset::register($this); ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" class="h-100">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php $this->registerCsrfMetaTags() ?>
    <title><?= Html::encode($this->title ?: Yii::$app->name) ?></title>
    <?php $this->head() ?>
</head>
<body class="d-flex flex-column h-100">
<?php $this->beginBody() ?>

<div class="wrap">
    <?php
    NavBar::begin([
        'brandLabel' => Yii::$app->name,
        'brandUrl' => Yii::$app->homeUrl,
        'options' => ['class' => 'navbar-expand-md navbar-dark bg-dark fixed-top'],
    ]);
    echo Nav::widget([
        'options' => ['class' => 'navbar-nav me-auto mb-2 mb-md-0'],
        'items' => [
            ['label' => 'Home', 'url' => ['/site/index']],
            ['label' => 'Admin', 'url' => ['/admin/default/index']],
            Yii::$app->user->isGuest
                ? ['label' => 'Login', 'url' => ['/site/login']]
                : [
                    'label' => 'Logout (' . Html::encode(Yii::$app->user->identity->username) . ')',
                    'url' => ['/site/logout'],
                    'linkOptions' => ['data-method' => 'post'],
                ],
        ],
    ]);
    NavBar::end();
    ?>

    <main class="flex-shrink-0" role="main">
        <div class="container" style="margin-top: 4.5rem;">
            <?php foreach (Yii::$app->session->getAllFlashes() as $type => $messages): ?>
                <?php foreach ((array) $messages as $message): ?>
                    <?= Alert::widget(['options' => ['class' => 'alert-' . $type], 'body' => $message]) ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
            <?= $content ?>
        </div>
    </main>
</div>

<footer class="site-footer">
    <div class="container">
        <p class="float-start">&copy; <?= date('Y') ?> <?= Html::encode(Yii::$app->name) ?></p>
        <p class="float-end"><?= Html::encode('Powered by Yii ' . Yii::getVersion()) ?></p>
    </div>
</footer>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>

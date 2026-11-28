<?php

declare(strict_types=1);

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var Throwable|null $exception */

$this->title = ($exception instanceof \yii\web\HttpException && $exception->statusCode !== null)
    ? $exception->statusCode
    : 'Error';
?>
<div class="site-error">
    <h1><?= Html::encode($this->title) ?></h1>

    <div class="alert alert-danger">
        <?= nl2br(Html::encode($exception !== null ? $exception->getMessage() : 'An error occurred.')) ?>
    </div>

    <p>
        The above error occurred while the Web server was processing your request.
    </p>
    <p>
        Please contact us if you think this is a server error. Thank you.
    </p>
</div>

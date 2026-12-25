<?php

declare(strict_types=1);

use app\models\LoginForm;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\jquery\widgets\ActiveFormClientScript;

/** @var yii\web\View $this */
/** @var LoginForm $model */

$this->title = 'Admin Login';
?>
<div class="admin-default-login">
    <div class="row justify-content-center">
        <div class="col-lg-4">
            <h1 class="h3 mb-3"><?= Html::encode($this->title) ?></h1>

            <?php $form = ActiveForm::begin([
                'id' => 'login-form',
                'enableAjaxValidation' => false,
                'enableClientValidation' => true,
                'clientScript' => ['class' => ActiveFormClientScript::class],
            ]); ?>

            <?= $form->field($model, 'username')->textInput(['autofocus' => true]) ?>

            <?= $form->field($model, 'password')->passwordInput() ?>

            <?= $form->field($model, 'rememberMe')->checkbox() ?>

            <div class="d-grid gap-2">
                <?= Html::submitButton('Login', ['class' => 'btn btn-primary', 'name' => 'login-button']) ?>
            </div>

            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>

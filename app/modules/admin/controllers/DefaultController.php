<?php

declare(strict_types=1);

namespace app\modules\admin\controllers;

use app\models\LoginForm;
use Yii;
use yii\web\Response;

/**
 * Admin module default controller (FR-3.1): login + placeholder dashboard.
 * A production admin panel is out of scope for the template (section 9.1).
 */
class DefaultController extends BaseController
{
    public function actionIndex(): string
    {
        return $this->render('index');
    }

    public function actionLogin(): Response|string
    {
        if (!Yii::$app->user->isGuest) {
            return $this->redirect(['default/index']);
        }

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->redirect(['default/index']);
        }
        $model->password = '';

        return $this->render('login', ['model' => $model]);
    }

    public function actionLogout(): Response
    {
        Yii::$app->user->logout();

        return $this->redirect(['default/login']);
    }
}

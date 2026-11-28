<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\LoginForm;
use Yii;
use yii\web\Controller;
use yii\web\Response;

/**
 * Public-site controllers stay THIN (FR-5.4): every action delegates its
 * use case to a service in app/services/ and hands the result to a view.
 *
 *     public function actionIndex(): string
 *     {
 *         $posts = Yii::$app->get('postService')->latestPosts(5);
 *         return $this->render('index', ['posts' => $posts]);
 *     }
 *
 * The shipped welcome page is static, so no service is called below.
 */
class SiteController extends Controller
{
    /**
     * Views live at app/views (SRS tree), not app/controllers/views — set
     * explicitly because viewPath is otherwise derived from the class location.
     */
    public $viewPath = '@app/views';

    public function actionIndex(): string
    {
        return $this->render('index');
    }

    public function actionLogin(): Response|string
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->goBack();
        }
        $model->password = '';

        return $this->render('login', ['model' => $model]);
    }

    public function actionLogout(): Response
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }

    public function actionError(): string
    {
        $exception = Yii::$app->errorHandler->exception;

        if ($exception !== null) {
            return $this->render('error', ['exception' => $exception]);
        }

        return 'The requested page does not exist.';
    }
}

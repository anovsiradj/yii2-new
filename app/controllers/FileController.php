<?php

declare(strict_types=1);

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;

/**
 * Placeholder download controller (FR-8.5).
 *
 * Uploads live in storage/uploads — deliberately OUTSIDE the docroot — so every
 * download flows through this action and can be authorized (NFR-1.2).
 *
 * AUTHORIZATION IS THE APPLICATION'S RESPONSIBILITY: before shipping, replace
 * the comment below with a real check, e.g.
 *
 *     if (!Yii::$app->user->can('file/download')) {
 *         throw new \yii\web\ForbiddenHttpException('Not allowed.');
 *     }
 *
 * and extend it per file-ownership rules as your project requires.
 */
class FileController extends Controller
{
    /**
     * Views live at app/views (SRS tree), not app/controllers/views — set
     * explicitly because viewPath is otherwise derived from the class location.
     */
    public $viewPath = '@app/views';

    /**
     * Streams a file from @storage. `$path` is relative to @storage
     * (e.g. `uploads/invoices/a1b2c3.pdf`, as returned by Storage::saveUpload()).
     */
    public function actionDownload(string $path): Response
    {
        $base = realpath(Yii::getAlias('@storage'));
        $target = realpath(Yii::getAlias('@storage/' . $path));

        // Path-traversal guard: the resolved path must stay inside @storage.
        if ($base === false || $target === false || !str_starts_with($target, $base . DIRECTORY_SEPARATOR)) {
            throw new \yii\web\NotFoundHttpException('File not found.');
        }

        // TODO(application): authorize the current user for this file before streaming.

        return Yii::$app->response->sendFile($target);
    }
}

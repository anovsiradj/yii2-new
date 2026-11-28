<?php

declare(strict_types=1);

namespace app\components;

use Yii;
use yii\base\Component;
use yii\helpers\FileHelper;
use yii\web\UploadedFile;

/**
 * Storage component (FR-8.4) — single access point to the durable-data
 * directories under @storage (uploads, backups).
 *
 * `storage/` is NOT inside public/ and must never be symlinked into it
 * (FR-8.3/NFR-1.2): files are served through app/controllers/FileController.php
 * so the application can authorize every download.
 */
class Storage extends Component
{
    /** @return string path to the uploads directory (@storage/uploads) */
    public function uploadPath(): string
    {
        return Yii::getAlias('@storage/uploads');
    }

    /** @return string path to the backups directory (@storage/backups) */
    public function backupPath(): string
    {
        return Yii::getAlias('@storage/backups');
    }

    /**
     * Moves an uploaded file into @storage/uploads[/<subdir>] and returns the
     * path relative to @storage, e.g. `uploads/invoices/a1b2c3.pdf`.
     */
    public function saveUpload(UploadedFile $file, string $subdir = ''): string
    {
        $relativeDir = 'uploads';
        if ($subdir !== '') {
            $relativeDir .= '/' . trim($subdir, '/\\');
        }

        $absoluteDir = Yii::getAlias('@storage/' . $relativeDir);
        FileHelper::createDirectory($absoluteDir);

        // Never trust the client name for storage: keep the extension only.
        $extension = strtolower((string) $file->extension);
        $name = uniqid('', false) . ($extension !== '' ? '.' . $extension : '');
        if (!$file->saveAs($absoluteDir . '/' . $name)) {
            throw new \RuntimeException("Failed to save uploaded file: {$file->name}");
        }

        return $relativeDir . '/' . $name;
    }
}

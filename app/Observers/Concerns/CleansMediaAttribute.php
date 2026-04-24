<?php

namespace App\Observers\Concerns;

use App\Services\MediaService;
use Illuminate\Database\Eloquent\Model;

/**
 * Observer helper: média-attribútum változása/törlése esetén törli a régi fájlt.
 */
trait CleansMediaAttribute
{
    /**
     * Delete the previous file when the media attribute changes.
     */
    protected function cleanReplacedMedia(Model $model, string $attribute): void
    {
        if (!$model->wasChanged($attribute)) {
            return;
        }

        $old = $model->getOriginal($attribute);
        $new = $model->getAttribute($attribute);
        if ($old === $new) {
            return;
        }

        app(MediaService::class)->deleteIfLocal($old);
    }

    /**
     * Delete the current file when the record is being removed.
     */
    protected function cleanDeletedMedia(Model $model, string $attribute): void
    {
        app(MediaService::class)->deleteIfLocal($model->getAttribute($attribute));
    }
}

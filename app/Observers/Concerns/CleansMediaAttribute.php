<?php

namespace App\Observers\Concerns;

use App\Services\MediaService;
use Illuminate\Database\Eloquent\Model;

/**
 * Observer helper: média-attribútum változása/törlése esetén törli a régi fájlt.
 */
trait CleansMediaAttribute
{
    // Régi fájl törlése, ha a media attribútum értéke megváltozott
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

    // Aktuális fájl törlése a rekord törlésekor
    protected function cleanDeletedMedia(Model $model, string $attribute): void
    {
        app(MediaService::class)->deleteIfLocal($model->getAttribute($attribute));
    }
}

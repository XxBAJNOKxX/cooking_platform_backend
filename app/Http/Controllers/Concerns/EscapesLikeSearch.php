<?php

namespace App\Http\Controllers\Concerns;

/**
 * LIKE wildcard karakterek (`%`, `_`, `\`) escape-elése kereső inputon.
 */
trait EscapesLikeSearch
{
    protected function escapeLike(?string $value): string
    {
        return addcslashes((string) $value, '%_\\');
    }
}

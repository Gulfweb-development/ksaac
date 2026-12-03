<?php

namespace App\Models\Concerns;

use App\Models\SeoMeta;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/** Content with an SEO section: models listed in App\Support\Seo\Seo::MODELS. */
trait HasSeo
{
    public function seo(): MorphOne
    {
        return $this->morphOne(SeoMeta::class, 'seoable');
    }

    public static function bootHasSeo(): void
    {
        static::deleted(fn ($record) => $record->seo()->delete());
    }
}

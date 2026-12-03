<?php

namespace App\Models;

use App\Models\Concerns\HasTranslatableFields;
use App\Support\Seo\SeoAnalyzer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** SEO overrides for one content record. Empty values fall back to the record's own content and Settings → SEO. */
class SeoMeta extends Model
{
    use HasTranslatableFields;

    protected $table = 'seo_meta';

    public array $translatable = ['title', 'description', 'focus_keyword', 'image_alt'];

    protected $fillable = ['title', 'description', 'focus_keyword', 'image', 'image_alt', 'slug', 'canonical_url', 'noindex', 'nofollow', 'schema_type'];

    protected function casts(): array
    {
        return [
            'noindex' => 'boolean',
            'nofollow' => 'boolean',
            'score' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Filament saves this row after the record and its uploads, so the score sees the final content.
        static::saving(function (self $meta) {
            if ($meta->seoable) {
                $meta->score = SeoAnalyzer::forRecord($meta->seoable->setRelation('seo', $meta))->score();
            }
        });
    }

    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasSiteSearch;
use App\Models\Concerns\HasTranslatableFields;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Project extends Model implements HasMedia
{
    use HasFactory, HasSeo, HasSiteSearch, HasTranslatableFields, InteractsWithMedia;

    public array $translatable = ['title', 'summary', 'body'];

    /** Columns the public search box looks in (HasSiteSearch). */
    protected array $searchable = ['title', 'summary'];

    protected $fillable = ['project_category_id', 'title', 'slug', 'summary', 'body', 'started_on', 'is_featured', 'is_published', 'sort', 'views'];

    protected function casts(): array
    {
        return [
            'started_on' => 'date',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'views' => 'integer',
        ];
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** Newest first; undated projects sort last. */
    public function scopeNewestFirst(Builder $query): void
    {
        $query->orderByRaw('started_on is null')->latest('started_on')->latest('id');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->singleFile();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProjectCategory::class, 'project_category_id');
    }
}

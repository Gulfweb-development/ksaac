<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasSiteSearch;
use App\Models\Concerns\HasTranslatableFields;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class News extends Model implements HasMedia
{
    use HasFactory, HasSeo, HasSiteSearch, HasTranslatableFields, InteractsWithMedia;

    protected $table = 'news';

    public array $translatable = ['title', 'excerpt', 'location', 'body'];

    /** Columns the public search box looks in (HasSiteSearch). */
    protected array $searchable = ['title', 'excerpt', 'location'];

    protected $fillable = ['title', 'slug', 'excerpt', 'location', 'body', 'published_at', 'is_featured', 'is_published'];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    /** Visible on the public site. Imported news have no date; they count as published. */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)
            ->where(fn (Builder $query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    /** Newest first; undated (imported) news sort last. */
    public function scopeNewestFirst(Builder $query): void
    {
        $query->latest('published_at')->latest('id');
    }

    /** Web-sized copy for the public site (see media_url()). */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('web')->performOnCollections('image')->width(900)->format('webp')->nonQueued();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->singleFile();
        $this->addMediaCollection('gallery');
    }
}

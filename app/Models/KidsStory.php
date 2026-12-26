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

class KidsStory extends Model implements HasMedia
{
    use HasFactory, HasSeo, HasSiteSearch, HasTranslatableFields, InteractsWithMedia;

    protected $table = 'kids_stories';

    public array $translatable = ['title', 'description'];

    protected array $searchable = ['title', 'description'];

    protected $fillable = ['title', 'slug', 'description', 'cover_color', 'is_published', 'sort'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** Admin order (sort), then oldest first. */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort')->oldest('id');
    }

    /** Web-sized copy for the public site (see media_url()). */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('web')->performOnCollections('cover')->width(800)->format('webp')->nonQueued();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile();
        // The story's illustrated pages, in reading order (how the old site shows stories).
        $this->addMediaCollection('pages');
        $this->addMediaCollection('file')->singleFile();
    }
}

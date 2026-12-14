<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasTranslatableFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Publication extends Model implements HasMedia
{
    use HasFactory, HasSeo, HasTranslatableFields, InteractsWithMedia;

    public array $translatable = ['title', 'author', 'description'];

    protected $fillable = ['publication_category_id', 'title', 'slug', 'author', 'year', 'description', 'purchase_url', 'cover_color', 'is_featured', 'is_published'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    /** Web-sized copy for the public site (see media_url()). */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('web')->performOnCollections('cover')->width(480)->format('webp')->nonQueued();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile();
        $this->addMediaCollection('file')->singleFile();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PublicationCategory::class, 'publication_category_id');
    }
}

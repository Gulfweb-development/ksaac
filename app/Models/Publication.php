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
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Publication extends Model implements HasMedia
{
    use HasFactory, HasSeo, HasSiteSearch, HasTranslatableFields, InteractsWithMedia;

    public array $translatable = ['title', 'author', 'description'];

    /** Columns the public search box looks in (HasSiteSearch). */
    protected array $searchable = ['title', 'author'];

    protected $fillable = ['publication_category_id', 'title', 'slug', 'author', 'year', 'pages', 'description', 'purchase_url', 'price', 'cover_color', 'is_featured', 'is_published', 'requires_login', 'sort', 'views'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'pages' => 'integer',
            'requires_login' => 'boolean',
            'views' => 'integer',
            'price' => 'decimal:3',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** Where "Order" goes: the admin purchase link, else the site's purchase form for this book. */
    public function purchaseLink(): string
    {
        return $this->purchase_url ?: localized_url('purchase').'?book='.$this->id;
    }

    /** "2.5 KD" / "2.5 د.ك", or null when no price is set. */
    public function priceLabel(): ?string
    {
        return $this->price === null ? null : __(':price KD', ['price' => (float) $this->price]);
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

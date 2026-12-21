<?php

namespace App\Models;

use App\Enums\Site;
use App\Models\Concerns\HasTranslatableFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class HeroSlide extends Model implements HasMedia
{
    use HasFactory, HasTranslatableFields, InteractsWithMedia;

    public array $translatable = ['kicker', 'title', 'highlight', 'subtitle', 'button_label', 'secondary_button_label'];

    protected $fillable = ['site', 'kicker', 'title', 'highlight', 'subtitle', 'button_label', 'button_url', 'secondary_button_label', 'secondary_button_url', 'image_position', 'is_active', 'sort'];

    protected function casts(): array
    {
        return [
            'site' => Site::class,
            'is_active' => 'boolean',
        ];
    }

    /** Web-sized copy for the public site (see media_url()). */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('web')->performOnCollections('image')->width(1800)->format('webp')->nonQueued();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->singleFile();
        // English version of an image with text baked in (legacy ksaac.org slides).
        $this->addMediaCollection('image_en')->singleFile();
        $this->addMediaCollection('video')->singleFile();
    }
}

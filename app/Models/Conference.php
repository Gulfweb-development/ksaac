<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasTranslatableFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Conference extends Model implements HasMedia
{
    use HasFactory, HasSeo, HasTranslatableFields, InteractsWithMedia;

    public array $translatable = ['title', 'venue', 'summary', 'body'];

    protected $fillable = ['title', 'slug', 'starts_on', 'ends_on', 'venue', 'summary', 'body', 'is_published'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_published' => 'boolean',
        ];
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
        $this->addMediaCollection('files');
    }
}

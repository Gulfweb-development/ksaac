<?php

namespace App\Models;

use App\Models\Concerns\HasTranslatableFields;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class BoardMember extends Model implements HasMedia
{
    use HasFactory, HasTranslatableFields, InteractsWithMedia;

    /** bio: plain text, one biography point per line. */
    public array $translatable = ['name', 'position', 'summary', 'bio'];

    protected $fillable = ['name', 'position', 'summary', 'bio', 'is_active', 'sort'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** Admin order (sort), then oldest first. */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort')->oldest('id');
    }

    /** Biography points in the current language (one per non-empty line). */
    public function bioPoints(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $this->bio))));
    }

    /** Web-sized copy for the public site (see media_url()). */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('web')->performOnCollections('photo')->width(600)->format('webp')->nonQueued();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photo')->singleFile();
    }
}

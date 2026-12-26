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

class Conference extends Model implements HasMedia
{
    use HasFactory, HasSeo, HasSiteSearch, HasTranslatableFields, InteractsWithMedia;

    public array $translatable = ['title', 'venue', 'summary', 'body'];

    /** Columns the public search box looks in (HasSiteSearch). */
    protected array $searchable = ['title', 'venue', 'summary'];

    protected $fillable = ['title', 'slug', 'starts_on', 'ends_on', 'venue', 'summary', 'body', 'is_published'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_published' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** Newest first; undated (archive) conferences sort last. */
    public function scopeNewestFirst(Builder $query): void
    {
        $query->orderByRaw('starts_on is null')->latest('starts_on')->latest('id');
    }

    /**
     * Date for display: "24 October 2018", "23–24 October 2017", "30 October – 2 November 2017"; null when undated.
     * $weekday prefixes a single day with its name ("Wednesday 24 October 2018").
     */
    public function dateText(bool $weekday = false): ?string
    {
        [$start, $end] = [$this->starts_on, $this->ends_on];
        if (! $start) {
            return null;
        }
        if (! $end || $end->isSameDay($start) || $end->lt($start)) {
            return $start->translatedFormat($weekday ? 'l j F Y' : 'j F Y');
        }
        if ($end->isSameMonth($start)) {
            return $start->format('j').'–'.$end->translatedFormat('j F Y');
        }

        return $start->translatedFormat($end->isSameYear($start) ? 'j F' : 'j F Y').' – '.$end->translatedFormat('j F Y');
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

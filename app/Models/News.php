<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasTranslatableFields;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class News extends Model implements HasMedia
{
    use HasFactory, HasSeo, HasTranslatableFields, InteractsWithMedia;

    protected $table = 'news';

    public array $translatable = ['title', 'excerpt', 'location', 'body'];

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

    /**
     * Every word of $term must appear in the title, summary or place (either language), case-insensitively.
     * Punctuation and Arabic tashkeel are ignored; alef/hamza, ة/ه and ى/ي variants match each other.
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        $words = collect(explode(' ', self::searchText($term)))->filter()->unique()->take(10);
        $columns = collect(['title', 'excerpt', 'location'])->crossJoin(['ar', 'en'])
            // MySQL compares JSON values case-sensitively; wrap() gives the driver's JSON path expression.
            ->map(fn (array $path) => 'lower('.$query->getQuery()->getGrammar()->wrap(implode('->', $path)).')');

        foreach ($words as $word) {
            // "_" matches any one letter, so أ/إ/آ/ا, ة/ه and ى/ي are interchangeable.
            $pattern = '%'.preg_replace('/[أإآاةهىي]/u', '_', $word).'%';
            $query->where(fn (Builder $query) => $columns->each(fn (string $column) => $query->orWhereRaw("{$column} like ?", [$pattern])));
        }
    }

    /** Search input → lower-case words: no punctuation (incl. LIKE wildcards), tashkeel or tatweel; "اً" tanween dropped (حديثاً → حديث). */
    public static function searchText(string $text): string
    {
        $text = preg_replace(['/ا?ً+ا?/u', '/[\x{064C}-\x{0652}\x{0640}]/u', '/[^\p{L}\p{N}]+/u'], ['', '', ' '], mb_strtolower($text));

        return trim($text);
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

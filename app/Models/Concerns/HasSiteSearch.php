<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Public-site search box (?q=) for models with translatable columns.
 * The model lists the columns to search in `protected array $searchable` (each is searched in ar and en).
 */
trait HasSiteSearch
{
    /**
     * Every word of $term must appear in one of the searchable columns (either language), case-insensitively.
     * Punctuation and Arabic tashkeel are ignored; alef/hamza, ة/ه and ى/ي variants match each other.
     * $columns narrows the search to some of the model's columns (information center advanced search).
     */
    public function scopeSearch(Builder $query, string $term, ?array $columns = null): void
    {
        $words = collect(explode(' ', self::searchText($term)))->filter()->unique()->take(10);
        $columns = collect($columns ?? $this->searchable)->crossJoin(['ar', 'en'])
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
}

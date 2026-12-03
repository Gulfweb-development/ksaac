<?php

namespace App\Support\Seo;

use App\Enums\Site;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Yoast-style SEO checklist, run per language that has a title. No readability analysis (unreliable for Arabic).
 * Each check is 'good' (1 point), 'warn' (½) or 'bad' (0); null = not applicable. Score = points / applicable checks.
 */
class SeoAnalyzer
{
    public const TITLE_MIN = 30;

    public const TITLE_MAX = 60;

    public const DESCRIPTION_MIN = 120;

    public const DESCRIPTION_MAX = 160;

    public const MIN_WORDS = 300;

    /** @param array<string, array{keyword: string, title: string, description: string, slug: string, text: string, image: bool, alt: string, has_body: bool}> $inputs keyed by locale */
    public function __construct(public readonly array $inputs) {}

    public static function forRecord(Model $record): self
    {
        $config = Seo::config($record);
        $seo = $record->seo;
        $image = (bool) $seo?->image || ($config['image'] && $record->getFirstMedia($config['image']));

        return new self(collect(config('app.supported_locales'))
            ->mapWithKeys(fn (string $locale) => [$locale => [
                'keyword' => (string) $seo?->getTranslation('focus_keyword', $locale, false),
                'title' => Seo::title($seo?->getTranslation('title', $locale, false), $record->getTranslation('title', $locale, false), Seo::site($record)),
                'description' => (string) ($seo?->getTranslation('description', $locale, false) ?: Seo::text($record, $config['description'], $locale)),
                'slug' => Seo::slug($record),
                'text' => Seo::text($record, $config['body'], $locale),
                'image' => $image,
                'alt' => (string) $seo?->getTranslation('image_alt', $locale, false),
                'has_body' => (bool) $config['body'],
            ]])
            ->all());
    }

    /** Live form state; $get is scoped to the SEO section (the record's own fields are one level up). */
    public static function forForm(Get $get, string $model): self
    {
        $config = Seo::config($model);
        $site = self::formSite($get, $model);

        return new self(collect(config('app.supported_locales'))
            ->mapWithKeys(fn (string $locale) => [$locale => [
                'keyword' => (string) $get("focus_keyword.{$locale}"),
                'title' => Seo::title($get("title.{$locale}"), $get("../title.{$locale}"), $site),
                'description' => (string) ($get("description.{$locale}") ?: ($config['description'] ? Seo::plain($get("../{$config['description']}.{$locale}")) : '')),
                'slug' => (string) ($get('../slug') ?: $get('slug')),
                'text' => $config['body'] ? Seo::plain($get("../{$config['body']}.{$locale}")) : '',
                'image' => filled($get('image')) || ($config['image'] && filled($get("../{$config['image']}"))),
                'alt' => (string) $get("image_alt.{$locale}"),
                'has_body' => (bool) $config['body'],
            ]])
            ->all());
    }

    /** The site of the record being edited: fixed per model, or the form's own site select (pages). */
    public static function formSite(Get $get, string $model): Site
    {
        $site = Seo::config($model)['site'] ?? $get('../site');

        return $site instanceof Site ? $site : (Site::tryFrom((string) $site) ?? Site::Ksaac);
    }

    /** @return array<string, array<string, array{status: ?string, label: string}>> locale => check => result (only languages with a title). */
    public function checks(): array
    {
        return collect($this->inputs)
            ->filter(fn (array $in) => filled($in['title']))
            ->map(fn (array $in, string $locale) => $this->checkLocale($in, $locale))
            ->all();
    }

    public function score(): int
    {
        $scores = collect($this->checks())->map(function (array $checks) {
            $applicable = collect($checks)->pluck('status')->filter();

            return $applicable->sum(fn (string $status) => ['good' => 1, 'warn' => 0.5, 'bad' => 0][$status]) / max(1, $applicable->count());
        });

        return (int) round(($scores->avg() ?? 0) * 100);
    }

    public static function color(?int $score): string
    {
        return match (true) {
            $score === null => 'gray',
            $score >= 80 => 'success',
            $score >= 50 => 'warning',
            default => 'danger',
        };
    }

    /** In range = good, a bit off = warn, empty or far off = bad. */
    public static function lengthStatus(int $length, int $min, int $max): string
    {
        return match (true) {
            $length >= $min && $length <= $max => 'good',
            $length > 0 && $length >= $min * 0.6 && $length <= $max * 1.15 => 'warn',
            default => 'bad',
        };
    }

    private function checkLocale(array $in, string $locale): array
    {
        $keyword = self::normalize($in['keyword']);
        $contains = fn (string $haystack) => $keyword !== '' && str_contains(self::normalize($haystack), $keyword);
        $kw = fn (bool $pass) => $pass ? 'good' : 'bad';
        $words = $in['text'] === '' ? 0 : count(preg_split('/\s+/u', $in['text']));
        $intro = Str::limit(Str::before($in['text']."\n", "\n"), 400, '');

        return [
            'keyword' => ['status' => $keyword === '' ? 'bad' : 'good', 'label' => __('Focus keyword is set')],
            'keyword_title' => ['status' => $kw($contains($in['title'])), 'label' => __('Focus keyword appears in the SEO title')],
            'keyword_description' => ['status' => $kw($contains($in['description'])), 'label' => __('Focus keyword appears in the meta description')],
            // Slugs are Latin, so only an English keyword can match.
            'keyword_slug' => ['status' => $locale === 'en' ? $kw($keyword !== '' && str_contains($in['slug'], Str::slug($in['keyword']))) : null, 'label' => __('Focus keyword appears in the slug')],
            'keyword_intro' => ['status' => $in['has_body'] ? $kw($contains($intro)) : null, 'label' => __('Focus keyword appears in the first paragraph')],
            'title_length' => ['status' => self::lengthStatus(mb_strlen($in['title']), self::TITLE_MIN, self::TITLE_MAX), 'label' => __('SEO title is :min–:max characters', ['min' => self::TITLE_MIN, 'max' => self::TITLE_MAX])],
            'description_length' => ['status' => self::lengthStatus(mb_strlen($in['description']), self::DESCRIPTION_MIN, self::DESCRIPTION_MAX), 'label' => __('Meta description is :min–:max characters', ['min' => self::DESCRIPTION_MIN, 'max' => self::DESCRIPTION_MAX])],
            'image' => ['status' => ! $in['image'] ? 'bad' : (filled($in['alt']) ? 'good' : 'warn'), 'label' => __('Has an image with alt text')],
            'content_length' => ['status' => $in['has_body'] ? ($words >= self::MIN_WORDS ? 'good' : ($words >= self::MIN_WORDS / 2 ? 'warn' : 'bad')) : null, 'label' => __('Content has at least :count words', ['count' => self::MIN_WORDS])],
        ];
    }

    /** Case-, diacritic- and letter-form-insensitive text for keyword matching (Arabic: أ/إ/آ→ا, ة→ه, ى→ي). */
    public static function normalize(string $text): string
    {
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', mb_strtolower(trim($text)));

        return strtr($text, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي']);
    }
}

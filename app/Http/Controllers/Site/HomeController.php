<?php

namespace App\Http\Controllers\Site;

use App\Enums\Site;
use App\Http\Controllers\Controller;
use App\Models\Conference;
use App\Models\HeroSlide;
use App\Models\KidsStory;
use App\Models\News;
use App\Models\Partner;
use App\Models\Project;
use App\Models\Publication;
use App\Models\Stat;
use App\Settings\HomepageSettings;
use App\Settings\KsaacSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Public home page. Sections, their order and headings come from HomepageSettings (admin → Homepage).
 * Each section key has a loader here and a partial in pages/home/sections/{key}.blade.php;
 * a loader returning null (nothing to show) hides its section.
 */
class HomeController extends Controller
{
    public function __invoke(HomepageSettings $settings): View
    {
        $sections = collect($settings->sections)
            ->filter(fn (array $section) => ($section['visible'] ?? false) && in_array($section['key'] ?? null, HomepageSettings::SECTIONS, true))
            ->map(fn (array $section) => [
                'key' => $section['key'],
                // Only the fields the admin form shows for this section (HomepageSettings::SECTION_FIELDS).
                ...collect(['kicker', 'title', 'subtitle'])->mapWithKeys(fn (string $field) => [
                    $field => HomepageSettings::usesField($section['key'], $field) ? localized_value($section[$field] ?? null) : '',
                ])->all(),
                'data' => $this->{$section['key']}($settings),
            ])
            ->reject(fn (array $section) => $section['data'] === null)
            ->values();

        return view('pages.home', ['sections' => $sections]);
    }

    private function hero(): ?Collection
    {
        return $this->orNull(HeroSlide::query()->where('site', Site::Ksaac)->where('is_active', true)->orderBy('sort')->with('media')->get());
    }

    private function stats(): ?Collection
    {
        return $this->orNull(Stat::query()->where('is_active', true)->orderBy('sort')->get());
    }

    private function about(HomepageSettings $settings): array
    {
        return [
            'body' => localized_value($settings->about_body),
            'quote' => localized_value($settings->about_quote),
            'quote_by' => localized_value($settings->about_quote_by),
            'button_label' => localized_value($settings->about_button_label),
            'button_url' => site_link($settings->about_button_url),
            'image' => ($path = $settings->about_images[0] ?? null) ? Storage::url($path) : null,
        ];
    }

    private function publications(): ?Collection
    {
        return $this->orNull(Publication::query()
            ->where('is_published', true)
            ->orderByDesc('is_featured')
            ->latest('id')
            ->with('media')
            ->take(10)
            ->get());
    }

    private function news(): ?Collection
    {
        return $this->orNull(News::query()
            ->where('is_published', true)
            // Imported news may have no date; they count as published.
            ->where(fn ($query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->latest('published_at')
            ->latest('id')
            ->with('media')
            ->take(4)
            ->get());
    }

    private function journal(HomepageSettings $settings): array
    {
        return [
            'body' => localized_value($settings->journal_body),
            'tags' => array_filter(array_map(fn (array $tag) => localized_value($tag), $settings->journal_tags)),
            'button_label' => localized_value($settings->journal_button_label),
            'url' => $settings->journal_url,
            'image' => $settings->journal_image ? Storage::url($settings->journal_image) : null,
        ];
    }

    private function conferences(): ?Collection
    {
        return $this->orNull(Conference::query()
            ->where('is_published', true)
            ->latest('starts_on')
            ->with('media')
            ->take(5)
            ->get());
    }

    private function project(): ?Project
    {
        return Project::query()->where('is_published', true)->orderByDesc('is_featured')->latest('id')->first();
    }

    private function kids(): ?array
    {
        $stories = KidsStory::query()->where('is_published', true)->orderBy('sort')->with('media')->take(6)->get();

        return $stories->isEmpty() ? null : ['stories' => $stories, 'app_url' => app(KsaacSettings::class)->android_app_url];
    }

    private function partners(): ?Collection
    {
        return $this->orNull(Partner::query()->where('is_active', true)->orderBy('sort')->with('media')->get());
    }

    private function newsletter(): array
    {
        return [];
    }

    private function orNull(Collection $items): ?Collection
    {
        return $items->isEmpty() ? null : $items;
    }
}

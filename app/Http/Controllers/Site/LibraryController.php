<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Conference;
use App\Models\KidsStory;
use App\Models\News;
use App\Models\Project;
use App\Models\Publication;
use App\Settings\KsaacSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Information center (`/library`): one catalogue search over publications, projects, news, events and kids stories.
 * Quick search (?q=) matches every word anywhere (publication category counts as its subject).
 * Advanced search (?mode=adv&subject=&author=&title=&publisher=) combines the filled fields:
 * subject and author only exist on publications; every item is published by the society, so publisher matches its name or nothing.
 * Any search can be narrowed by ?section= (one kind) and ?from=/?to= (year range; undated items drop out), e.g. from the header panel.
 */
class LibraryController extends Controller
{
    private const PER_PAGE = 20;

    /** ?section= values (header advanced search panel) → result kind. */
    public const SECTIONS = ['publications', 'projects', 'news', 'events', 'kids'];

    public function index(Request $request, KsaacSettings $settings): View
    {
        // Text fields are read whatever the tab: the header panel sends q with author.
        $fields = collect(['q', 'subject', 'author', 'title', 'publisher'])
            ->mapWithKeys(fn ($key) => [$key => trim((string) $request->query($key))])
            ->filter(fn ($value) => Publication::searchText($value) !== '');
        $filters = collect([
            'section' => in_array($request->query('section'), self::SECTIONS, true) ? $request->query('section') : null,
            'from' => $this->year($request->query('from')),
            'to' => $this->year($request->query('to')),
        ])->filter();

        $results = null;
        if ($fields->isNotEmpty() || $filters->isNotEmpty()) {
            $all = $this->search($fields, $filters, $settings);
            $page = LengthAwarePaginator::resolveCurrentPage();
            $results = (new LengthAwarePaginator($all->forPage($page, self::PER_PAGE)->values(), $all->count(), self::PER_PAGE, $page, ['path' => $request->url()]))->withQueryString();
        }

        return view('pages.library', [
            'advanced' => $request->query('mode') === 'adv',
            'fields' => $fields,
            'filters' => $filters,
            'results' => $results,
            'publisher' => localized_value($settings->org_name),
            'total' => $results ? null : Publication::published()->count() + Project::published()->count() + News::published()->count() + Conference::published()->count() + KidsStory::published()->count(),
        ]);
    }

    private function year(mixed $value): ?int
    {
        return is_numeric($value) && $value >= 1900 && $value <= 2100 ? (int) $value : null;
    }

    /** Matching items, publications first, as rows for the result list. */
    private function search(Collection $fields, Collection $filters, KsaacSettings $settings): Collection
    {
        // Publisher: all items share the society's name, so it either keeps everything or nothing.
        if ($fields->has('publisher')) {
            $needle = Publication::searchText($fields['publisher']);
            $names = collect($settings->org_name)->map(fn ($name) => Publication::searchText((string) $name));
            if (! $names->contains(fn ($name) => str_contains(self::loose($name), self::loose($needle)))) {
                return collect();
            }
        }

        $q = $fields->get('q');
        $title = $fields->get('title');
        // Subject and author only exist on publications.
        $sections = $fields->has('subject') || $fields->has('author') ? ['publications'] : self::SECTIONS;
        if ($filters->has('section')) {
            $sections = array_intersect($sections, [$filters['section']]);
        }
        // Shared filter for the non-publication sources: quick text or title, else everything.
        $filter = fn (Builder $query) => $query
            ->when($q, fn ($query) => $query->search($q))
            ->when($title, fn ($query) => $query->search($title, ['title']));

        $sources = [
            'publications' => fn () => Publication::query()->published()->with('category')
                ->when($q, fn ($query) => $query->where(fn ($query) => $query->search($q)->orWhereHas('category', fn ($category) => $category->search($q))))
                ->when($title, fn ($query) => $query->search($title, ['title']))
                ->when($fields->get('author'), fn ($query, $author) => $query->search($author, ['author']))
                ->when($fields->get('subject'), fn ($query, $subject) => $query->whereHas('category', fn ($category) => $category->search($subject)))
                ->orderByRaw('year is null')->orderByDesc('year')->orderByDesc('id')
                ->get()
                ->map(fn (Publication $item) => $this->row($item->title, 'publications/'.$item->slug, __('kind.book'), $item->category?->name, $item->author, $item->year)),
            'projects' => fn () => $filter(Project::query()->published())->newestFirst()->get()
                ->map(fn (Project $item) => $this->row($item->title, 'projects/'.$item->slug, __('kind.project'), year: $item->started_on?->year)),
            'news' => fn () => $filter(News::query()->published())->newestFirst()->get()
                ->map(fn (News $item) => $this->row($item->title, 'news/'.$item->slug, __('kind.news'), year: $item->published_at?->year)),
            'events' => fn () => $filter(Conference::query()->published())->newestFirst()->get()
                ->map(fn (Conference $item) => $this->row($item->title, 'events/'.$item->slug, __('kind.event'), year: $item->starts_on?->year)),
            'kids' => fn () => $filter(KidsStory::query()->published())->ordered()->get()
                ->map(fn (KidsStory $item) => $this->row($item->title, 'kids/'.$item->slug, __('kind.story'))),
        ];

        // shortcut: the year range is applied after loading (catalogue is a few hundred rows); move it into the queries if it grows.
        [$from, $to] = [$filters->get('from'), $filters->get('to')];

        return collect($sections)->flatMap(fn ($section) => $sources[$section]())
            ->when($from || $to, fn ($rows) => $rows->filter(fn ($row) => $row['year'] && $row['year'] >= ($from ?? 0) && $row['year'] <= ($to ?? PHP_INT_MAX)))
            ->values();
    }

    private function row(?string $title, string $path, string $kind, ?string $subject = null, ?string $author = null, ?int $year = null): array
    {
        return ['title' => (string) $title, 'url' => localized_url($path), 'kind' => $kind, 'subject' => $subject, 'author' => $author, 'year' => $year];
    }

    /** Same letter variants as the search scope: alef/hamza, ة/ه and ى/ي compare equal. */
    private static function loose(string $text): string
    {
        return preg_replace(['/[أإآ]/u', '/ة/u', '/ى/u'], ['ا', 'ه', 'ي'], $text);
    }
}

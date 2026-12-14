<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\News;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Public news: paginated list and detail page (published news only, see News::scopePublished). */
class NewsController extends Controller
{
    /** List with search (?q=) and year chips (?year=); both kept in the pagination links. */
    public function index(Request $request): View
    {
        $search = Str::limit(trim($request->string('q')), 100, '');
        // Chips: years that have dated news. Undated (imported) news show under "All" only.
        $years = News::query()->published()->whereNotNull('published_at')->pluck('published_at')
            ->map(fn ($date) => $date->year)->unique()->sortDesc()->values();
        $year = $years->contains($request->integer('year')) ? $request->integer('year') : null;

        return view('pages.news.index', [
            'news' => News::query()->published()
                ->when($search !== '', fn ($query) => $query->search($search))
                ->when($year, fn ($query) => $query->whereYear('published_at', $year))
                ->newestFirst()->with('media')->paginate(9)->withQueryString(),
            'search' => $search,
            'years' => $years,
            'year' => $year,
        ]);
    }

    public function show(string $slug): View
    {
        $news = News::query()->published()->where('slug', $slug)->with('media')->firstOrFail();

        // Newer/older neighbours in list order. shortcut: loads all published ids, fine for a few hundred news; switch to keyset queries if it grows to thousands.
        $ids = News::query()->published()->newestFirst()->pluck('id');
        $position = $ids->search($news->id);
        $neighbours = News::query()->findMany(array_filter([$newerId = $ids->get($position - 1), $olderId = $ids->get($position + 1)]))->keyBy('id');

        return view('pages.news.show', [
            'news' => $news,
            'newer' => $neighbours->get((int) $newerId),
            'older' => $neighbours->get((int) $olderId),
            'others' => News::query()->published()->whereKeyNot($news->id)->newestFirst()->with('media')->take(4)->get(),
        ]);
    }
}

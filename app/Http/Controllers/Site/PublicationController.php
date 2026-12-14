<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Publication;
use App\Models\PublicationCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Public publications: list (category sidebar, search, sort, pagination) and detail page. */
class PublicationController extends Controller
{
    private const SORTS = ['newest', 'oldest', 'title'];

    public function index(Request $request): View
    {
        $search = Str::limit(trim($request->string('q')), 100, '');
        $sort = in_array($request->query('sort'), self::SORTS, true) ? $request->query('sort') : 'newest';
        $categories = PublicationCategory::query()->orderBy('sort')
            ->withCount(['publications' => fn (Builder $query) => $query->published()])->get();
        $category = $categories->firstWhere('slug', $request->query('category'));

        $query = Publication::query()->published()
            ->when($category, fn (Builder $query) => $query->whereBelongsTo($category, 'category'))
            ->when($search !== '', fn (Builder $query) => $query->search($search))
            ->with(['media', 'category']);

        match ($sort) {
            // Books without a year sort last either way.
            'newest' => $query->orderByRaw('year is null')->orderByDesc('year')->orderByDesc('id'),
            'oldest' => $query->orderByRaw('year is null')->orderBy('year')->orderBy('id'),
            // English pages fall back to the Arabic title, so sort the same way.
            'title' => $query->orderByRaw('coalesce('.$this->json($query, 'title->'.app()->getLocale()).', '.$this->json($query, 'title->ar').')'),
        };

        return view('pages.publications.index', [
            'publications' => $query->paginate(12)->withQueryString(),
            'categories' => $categories,
            'category' => $category,
            'total' => $categories->sum('publications_count'),
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    public function show(string $slug): View
    {
        $publication = Publication::query()->published()->where('slug', $slug)->with(['media', 'category'])->firstOrFail();

        return view('pages.publications.show', [
            'publication' => $publication,
            'related' => $publication->category
                ? Publication::query()->published()->whereBelongsTo($publication->category, 'category')->whereKeyNot($publication->id)
                    ->latest('id')->with('media')->take(4)->get()
                : collect(),
        ]);
    }

    /** Driver-specific JSON path expression (MySQL / SQLite). */
    private function json(Builder $query, string $path): string
    {
        return $query->getQuery()->getGrammar()->wrap($path);
    }
}

<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Conference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Public conferences & events (`/events`): list (search, sort, pagination) and detail page. */
class ConferenceController extends Controller
{
    private const SORTS = ['newest', 'oldest', 'title'];

    public function index(Request $request): View
    {
        $search = Str::limit(trim($request->string('q')), 100, '');
        $sort = in_array($request->query('sort'), self::SORTS, true) ? $request->query('sort') : 'newest';

        $query = Conference::query()->published()
            ->when($search !== '', fn (Builder $query) => $query->search($search))
            ->with('media');

        match ($sort) {
            'newest' => $query->newestFirst(),
            // Undated (archive) conferences sort last either way.
            'oldest' => $query->orderByRaw('starts_on is null')->oldest('starts_on')->oldest('id'),
            // English pages fall back to the Arabic title, so sort the same way.
            'title' => $query->orderByRaw('coalesce('.$this->json($query, 'title->'.app()->getLocale()).', '.$this->json($query, 'title->ar').')'),
        };

        return view('pages.events.index', [
            'conferences' => $query->paginate(10)->withQueryString(),
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    public function show(string $slug): View
    {
        $conference = Conference::query()->published()->where('slug', $slug)->with('media')->firstOrFail();

        return view('pages.events.show', [
            'conference' => $conference,
            'others' => Conference::query()->published()->whereKeyNot($conference->id)->newestFirst()->with('media')->take(4)->get(),
        ]);
    }

    /** Driver-specific JSON path expression (MySQL / SQLite). */
    private function json(Builder $query, string $path): string
    {
        return $query->getQuery()->getGrammar()->wrap($path);
    }
}

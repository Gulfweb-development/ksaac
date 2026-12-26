<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\KidsStory;
use App\Models\Project;
use App\Settings\KsaacSettings;
use Illuminate\View\View;

/** Kids corner (`/kids`): illustrated stories list and the page-by-page story reader. */
class KidsStoryController extends Controller
{
    public function index(KsaacSettings $settings): View
    {
        return view('pages.kids.index', [
            // shortcut: no pagination (a handful of stories), add it if the list grows past ~30.
            'stories' => KidsStory::query()->published()->ordered()->with('media')->get(),
            'appUrl' => $settings->android_app_url,
            // The "Monthly Children's Book" project the stories come from (imported slug); its link hides if it is renamed or unpublished.
            'series' => Project::query()->published()->where('slug', 'project-5')->first(),
        ]);
    }

    public function show(string $slug): View
    {
        $story = KidsStory::query()->published()->where('slug', $slug)->with('media')->firstOrFail();

        return view('pages.kids.show', [
            'story' => $story,
            'others' => KidsStory::query()->published()->ordered()->whereKeyNot($story->id)->with('media')->take(3)->get(),
        ]);
    }
}

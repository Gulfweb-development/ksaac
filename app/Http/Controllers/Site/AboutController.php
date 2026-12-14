<?php

namespace App\Http\Controllers\Site;

use App\Enums\Site;
use App\Http\Controllers\Controller;
use App\Models\BoardMember;
use App\Models\Page;
use App\Settings\KsaacSettings;
use Illuminate\View\View;

/** About section: the society (admin page "about"), board of directors, general assembly members (Website settings). */
class AboutController extends Controller
{
    public function about(KsaacSettings $settings): View
    {
        return view('pages.about.index', [
            'page' => Page::query()->where('site', Site::Ksaac)->where('slug', 'about')->where('is_published', true)->with('media')->firstOrFail(),
            'orgName' => localized_value($settings->org_name),
            'boardCount' => BoardMember::query()->active()->count(),
            'assemblyCount' => count($settings->assembly_members),
        ]);
    }

    public function board(): View
    {
        return view('pages.about.board', [
            'members' => BoardMember::query()->active()->ordered()->with('media')->get(),
        ]);
    }

    public function assembly(KsaacSettings $settings): View
    {
        return view('pages.about.assembly', [
            'members' => $settings->assembly_members,
            'deceased' => $settings->assembly_deceased,
        ]);
    }
}

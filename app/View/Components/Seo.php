<?php

namespace App\View\Components;

use App\Support\Seo\SeoTags;
use Illuminate\Database\Eloquent\Model;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * All SEO <head> tags for a public page. Put it in the layout <head>, next to <x-ga4 />:
 *   detail page: <x-seo :model="$news" />
 *   other pages: <x-seo :title="__('News')" :breadcrumbs="[__('News') => route('news.index')]" />
 */
class Seo extends Component
{
    public SeoTags $seo;

    /** @param array<string, string> $breadcrumbs name => url (Home is added automatically) */
    public function __construct(?Model $model = null, ?string $title = null, ?string $description = null, array $breadcrumbs = [])
    {
        $this->seo = new SeoTags($model, $title, $description, $breadcrumbs);
    }

    public function render(): View
    {
        return view('components.seo');
    }
}

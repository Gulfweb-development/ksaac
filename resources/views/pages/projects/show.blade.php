{{-- Project detail: image, body (rich text, falls back to summary), share; sidebar with project facts and other projects. --}}
@php
    $image = media_url($project->getFirstMedia('image'));
    $body = rich_text($project->getTranslations('body'));
@endphp
<x-layouts.site :model="$project">
    <x-site.page-hero :crumbs="[__('Society Projects') => localized_url('projects'), Str::limit($project->title, 45) => null]">
        <h1 class="article-title">{{ $project->title }}</h1>
    </x-site.page-hero>

    <section class="sec sec-tight">
        <div class="wrap article-grid">
            <article>
                @if ($image)
                    <figure class="figure">
                        <span class="bg" style="background-image:url('{{ $image }}')" aria-hidden="true"></span>
                        <img src="{{ $image }}" alt="{{ $project->title }}" fetchpriority="high">
                    </figure>
                @endif

                @if ($body !== '')
                    <div class="prose">{!! $body !!}</div>
                @elseif ($project->summary)
                    <div class="prose"><p>{{ $project->summary }}</p></div>
                @endif

                <x-site.share />
            </article>

            <aside class="side">
                <div class="card side-card">
                    <h3>{{ __('Project information') }}</h3>
                    <ul class="facts">
                        @if ($project->started_on)
                            <li><span class="ic"><x-site.icon name="calendar" size="20" /></span><span><small>{{ __('Started') }}</small>{{ $project->started_on->year }}</span></li>
                        @endif
                        <li><span class="ic"><x-site.icon name="users" size="20" /></span><span><small>{{ __('Organizer') }}</small>{{ localized_value(setting('ksaac.org_name')) }}</span></li>
                    </ul>
                </div>

                @if ($others->isNotEmpty())
                    <div class="card side-card">
                        <h3>{{ __('Other projects') }}</h3>
                        <ul class="side-list">
                            @foreach ($others as $item)
                                <li>
                                    <a href="{{ localized_url('projects/'.$item->slug) }}">
                                        @if ($thumb = media_url($item->getFirstMedia('image')))
                                            <span class="th"><img src="{{ $thumb }}" alt="" loading="lazy"></span>
                                        @else
                                            <span class="th icon"><x-site.icon name="target" /></span>
                                        @endif
                                        <span><b>{{ $item->title }}</b>@if ($item->started_on)<small>{{ $item->started_on->year }}</small>@endif</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        <a href="{{ localized_url('projects') }}" class="more" style="margin-top:18px">{{ __('All projects') }} <x-site.icon name="arrow" size="16" /></a>
                    </div>
                @endif
            </aside>
        </div>
    </section>
</x-layouts.site>

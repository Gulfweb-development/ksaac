<x-layouts.site>

    {{-- ===== Hero slideshow (js/site/main.js) ===== --}}
    <section class="hs" aria-roledescription="carousel" aria-label="{{ __('Society highlights') }}">
        <div class="slides" style="transform: translateX(0%)">
            <figure class="slide on" aria-hidden="false">
                <img src="{{ Vite::asset('resources/images/site/hero/conference-group.jpg') }}" alt="{{ __('Group photo of participants at a Society conference') }}" style="object-position: 30% center" width="1800" height="540" fetchpriority="high">
                <div class="shade" aria-hidden="true"></div>
                <div class="wrap stxt-wrap">
                    <div class="stxt">
                        <span class="chip">{{ __('Non-profit society · since 1980') }}</span>
                        <h1 class="h1">{{ __('Towards a better') }}<br><span>{{ __('Arab childhood since 1980') }}</span></h1>
                        <p class="slead">{{ __('Advancing specialized knowledge in early childhood development and education in the Arab world.') }}</p>
                        <div class="sbtns">
                            <a href="{{ localized_url('about') }}" class="btn btn-primary">{{ __('Learn about the Society') }} <x-site.icon name="arrow" /></a>
                            <a href="{{ localized_url('publications') }}" class="btn btn-ghost">{{ __('Latest publications') }}</a>
                        </div>
                    </div>
                </div>
            </figure>

            <figure class="slide" aria-hidden="true" inert>
                <img src="{{ Vite::asset('resources/images/site/hero/board-members.jpg') }}" alt="{{ __("Board members in front of the Society's library") }}" style="object-position: 15% 35%" width="1800" height="720">
                <div class="shade" aria-hidden="true"></div>
                <div class="wrap stxt-wrap">
                    <div class="stxt">
                        <span class="chip">{{ __('About us') }}</span>
                        <h2 class="h1">{{ __('A non-profit society') }}<br><span>{{ __('serving Arab children') }}</span></h2>
                        <p class="slead">{{ __('We support new research and produce analytical, diagnostic and technical tools for early childhood and education.') }}</p>
                        <div class="sbtns">
                            <a href="{{ localized_url('about') }}" class="btn btn-primary">{{ __('Our mission') }} <x-site.icon name="arrow" /></a>
                        </div>
                    </div>
                </div>
            </figure>

            <figure class="slide" aria-hidden="true" inert>
                <img src="{{ Vite::asset('resources/images/site/hero/honoring-ceremony.jpg') }}" alt="{{ __('Two photos from an honouring ceremony') }}" style="object-position: left center" width="1800" height="663" loading="lazy" decoding="async">
                <div class="shade" aria-hidden="true"></div>
                <div class="wrap stxt-wrap">
                    <div class="stxt">
                        <span class="chip">{{ __('Society news') }}</span>
                        <h2 class="h1">{{ __('Honouring the pioneers') }}<br><span>{{ __('of Arab childhood') }}</span></h2>
                        <p class="slead">{{ __("The Society's participations, meetings and tributes to the pioneers of Arab childhood.") }}</p>
                        <div class="sbtns">
                            <a href="{{ localized_url('news') }}" class="btn btn-primary">{{ __('Latest news') }} <x-site.icon name="arrow" /></a>
                        </div>
                    </div>
                </div>
            </figure>
        </div>
        <div class="wrap hs-ui-wrap">
            <div class="slider-ui">
                <button type="button" class="sbtn" aria-label="{{ __('Previous slide') }}" data-action="prev"><x-site.icon name="prev" /></button>
                <button type="button" class="sbtn" aria-label="{{ __('Pause slideshow') }}" data-action="pause">
                    <span class="ic-play" hidden><x-site.icon name="play" size="16" /></span>
                    <span class="ic-pause"><x-site.icon name="pause" size="16" /></span>
                </button>
                <button type="button" class="sbtn" aria-label="{{ __('Next slide') }}" data-action="next"><x-site.icon name="next" /></button>
                <span class="dots">
                    @foreach (range(1, 3) as $i)
                        <button type="button" @class(['dot', 'on' => $i === 1]) aria-label="{{ __('Slide :n', ['n' => $i]) }}" data-action="go" data-i="{{ $i - 1 }}"></button>
                    @endforeach
                </span>
                <span class="sctr">01 / 03</span>
            </div>
        </div>
    </section>

    {{-- ===== Stats ===== --}}
    <div class="wrap stats-wrap">
        <div class="stats rv">
            <div class="stat"><div class="num">1980</div><div class="stat-l">{{ __('Year founded') }}</div></div>
            <div class="stat"><div class="num"><span class="count" style="--to:{{ now()->year - 1980 }}"></span></div><div class="stat-l">{{ __('Years of service') }}</div></div>
            <div class="stat"><div class="num"><span class="count plus" style="--to:100"></span></div><div class="stat-l">{{ __('stat.publications') }}</div></div>
            <div class="stat"><div class="num"><span class="count plus" style="--to:20"></span></div><div class="stat-l">{{ __('stat.conferences') }}</div></div>
            <div class="stat"><div class="num"><span class="count plus" style="--to:10"></span></div><div class="stat-l">{{ __('stat.projects') }}</div></div>
        </div>
    </div>

    {{-- ===== About ===== --}}
    <section class="sec" style="padding-bottom:64px">
        <div class="wrap about-grid">
            <div class="about-img ph rv"><img class="fill-img" src="{{ Vite::asset('resources/images/site/hero/board-members.jpg') }}" alt="{{ __("Board members in front of the Society's library") }}" width="1800" height="720" loading="lazy" decoding="async"><span class="ph-cap" style="position:relative">{{ __('Society Board of Directors') }}</span></div>
            <div class="rv">
                <span class="eyebrow">{{ __('About us') }}</span>
                <h2 class="h2">{{ __('A non-profit society serving Arab children') }}</h2>
                <p class="lead">{{ __('The Kuwait Society for the Advancement of Arab Children has been a registered non-profit organization since 1980. It works to advance specialized knowledge in the development of young children and education in the Arab world, to support new pedagogical research, and to add analytical, diagnostic and technical tools.') }}</p>
                <div class="mission">
                    <span class="mono" style="flex:none;background:#fff"><x-site.icon name="target" size="20" /></span>
                    <div>
                        <div style="font-weight:600;font-size:16px">{{ __('Our mission') }}</div>
                        <p style="color:#33506D;font-size:16px;margin-top:4px">{{ __('Advancing specialized knowledge in early childhood development and education in the Arab world.') }}</p>
                    </div>
                </div>
                <a href="{{ localized_url('about') }}" class="btn btn-primary" style="margin-top:28px">{{ __('Learn about the Society') }} <x-site.icon name="arrow" /></a>
            </div>
        </div>
    </section>

    {{-- ===== Publications (marquee) ===== --}}
    <section class="sec pubs" style="padding-top:72px;background:#1B5FAA;position:relative;overflow:hidden">
        <div class="blob ring" style="width:420px;height:420px;top:-200px;left:-140px;border:2px dashed rgba(255,255,255,.22)" aria-hidden="true"></div>
        <div class="blob" style="width:320px;height:320px;bottom:-180px;right:-90px;background:rgba(34,166,222,.35)" aria-hidden="true"></div>
        <div class="wrap">
            <x-site.section-head :eyebrow="__('Latest publications')" :title="__('Society Publications')" :lead="__('Peer-reviewed books and studies on education and childhood.')"
                :link="localized_url('publications')" :link-label="__('View all')" />
        </div>
        <x-site.marquee :label="__('Society Publications')">
            @foreach ($books as $book)
                <x-site.book-card :book="$book" />
            @endforeach
        </x-site.marquee>
    </section>

    {{-- ===== News ===== --}}
    <section class="sec" style="background:#FFFFFF">
        <div class="wrap">
            <x-site.section-head :eyebrow="__('Society news')" :title="__('Latest news')" :lead="__('The Society\'s participations, meetings and tributes to the pioneers of Arab childhood.')"
                :link="localized_url('news')" :link-label="__('All news')" />
            <div class="news-wrap">
                <article class="card news-big rv">
                    <div class="news-big-body">
                        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                            <span class="chip"><x-site.icon name="pin" size="13" stroke-width="2" /> {{ __('Sharjah') }}</span>
                            <span class="ndate"><x-site.icon name="calendar" size="15" /> {{ __('3–5 November 2024') }}</span>
                        </div>
                        <h3 class="news-big-t">{{ __('Deputy Chairman takes part in the Sharjah Publishers Conference') }}</h3>
                        <p class="news-big-x">{{ __('Prof. Ali Ashour Al-Jaafer, the Society\'s Deputy Chairman, took part in the Publishers Conference organized by the Sharjah Book Authority with the International Publishers Association, presenting three translated books newly published by the Society with Takween Publishing.') }}</p>
                        <span class="nline" aria-hidden="true"></span>
                        <a href="{{ localized_url('news/12') }}" class="news-cta"><span class="news-cta-ic"><x-site.icon name="arrow" /></span>{{ __('Read the story') }}</a>
                    </div>
                    <div class="news-big-img ph"><img class="fill-img" src="{{ Vite::asset('resources/images/site/news/sharjah-publishers-2024.jpg') }}" alt="{{ __('The Deputy Chairman at the Sharjah Publishers Conference') }}" style="object-position: center" width="396" height="368" loading="lazy" decoding="async"><span class="ph-cap" style="position:absolute;top:0;right:0">{{ __('Society news') }}</span></div>
                </article>
                <div class="news-list">
                    @foreach ($news as $item)
                        <x-site.news-row :news="$item" />
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- ===== Journal ===== --}}
    <section style="padding:0 0 96px">
        <div class="wrap">
            <div class="journal rv">
                <div class="blob" style="width:360px;height:360px;top:-140px;left:-120px;background:#E1F0FA" aria-hidden="true"></div>
                <div class="jbook" style="position:relative;display:flex;align-items:center;justify-content:center">
                    <img src="{{ Vite::asset('resources/images/site/journal/arab-childhood-journal.webp') }}" alt="{{ __('Journal of Arab Children cover') }}" style="width:100%;max-width:320px;height:auto;display:block;filter:drop-shadow(0 30px 40px rgba(15,42,74,.28))" width="1120" height="1086" loading="lazy" decoding="async">
                </div>
                <div style="position:relative">
                    <span class="eyebrow">{{ __('Periodical') }}</span>
                    <h2 class="h2">{{ __('Journal of Arab Children') }}</h2>
                    <p class="lead" style="max-width:640px">{{ __('A quarterly, peer-reviewed scientific journal offering readers interested in Arab childhood rigorous studies and research, along with general readings for specialists and the wider public. It also highlights the Society\'s scientific and educational activities and projects.') }}</p>
                    <div class="tags">
                        <span>{{ __('Scientific research and studies') }}</span>
                        <span>{{ __('Arab childhood issues') }}</span>
                        <span>{{ __('Education and early development') }}</span>
                    </div>
                    <p style="font-size:14px;color:#4A6178;margin-top:18px">{{ __('Published with the support of the Kuwait Foundation for the Advancement of Sciences.') }}</p>
                    <a href="https://www.jac-kw.org/" class="btn btn-primary" style="margin-top:32px">{{ __('Browse the journal') }} <x-site.icon name="arrow" /></a>
                </div>
            </div>
        </div>
    </section>

    {{-- ===== Conferences ===== --}}
    <section class="sec" style="padding-top:0">
        <div class="wrap">
            <x-site.section-head :eyebrow="__('Conferences')" :title="__('Bringing researchers and educators together')"
                :link="localized_url('events')" :link-label="__('All conferences')" />
            <div class="conf-grid">
                <article class="card conf-main rv">
                    <div class="ph"><img class="fill-img" src="{{ Vite::asset('resources/images/site/hero/conference-group.jpg') }}" alt="{{ __('From a Society conference') }}" style="object-position:85% center" width="1800" height="540" loading="lazy" decoding="async"></div>
                    <div style="padding:28px 30px 30px">
                        <span class="chip">{{ __('Most recent') }}</span>
                        <h3 style="font-size:24px;font-weight:600;line-height:1.5;margin-top:14px">{{ __('Forum: “Childhood in the Information Technology Age”') }}</h3>
                        <p style="font-size:16px;color:#4A6178;margin-top:10px">{{ __('The forum discussed children\'s daily reliance on smartphones — their benefits alongside a number of drawbacks.') }}</p>
                        <div style="display:flex;gap:20px;flex-wrap:wrap;margin-top:14px;font-size:15px;color:#4A6178">
                            <span style="display:inline-flex;align-items:center;gap:8px"><x-site.icon name="calendar" size="16" stroke="#1B5FAA" /> {{ __('24 October 2018') }}</span>
                            <span style="display:inline-flex;align-items:center;gap:8px"><x-site.icon name="pin" size="16" stroke="#1B5FAA" /> {{ __('Atlantis Hall, Marina Hotel') }}</span>
                        </div>
                        <a href="{{ localized_url('events/childhood-it-age') }}" class="more" style="margin-top:20px">{{ __('Details') }} <x-site.icon name="arrow" size="16" /></a>
                    </div>
                </article>
                <div class="conf-list">
                    <x-site.conf-item :url="localized_url('events')" :title="__('Second International Conference on the Reggio Emilia Approach')" />
                    <x-site.conf-item :url="localized_url('events')" :title="__('Community Creativity Award')" />
                    <x-site.conf-item :url="localized_url('events')" :title="__('First IBBY Conference (International Board on Books for Young People)')" />
                    <x-site.conf-item :url="localized_url('events')" icon="school" :title="__('Workshop on peer-review and publishing standards for Arab educational journals')" :meta="__('Amman · 23–24 October 2017 · with the Shamaa network')" />
                </div>
            </div>
        </div>
    </section>

    {{-- ===== Latest project ===== --}}
    <section style="padding:0 0 96px">
        <div class="wrap">
            <div class="project rv">
                <div class="blob ring" style="width:340px;height:340px;top:-120px;left:-80px;border:2px dashed rgba(255,255,255,.25)" aria-hidden="true"></div>
                <div class="blob" style="width:220px;height:220px;bottom:-110px;left:180px;background:rgba(34,166,222,.35)" aria-hidden="true"></div>
                <div style="position:relative">
                    <span class="eyebrow" style="color:#D6ECFA">{{ __('Latest project') }}</span>
                    <h2 class="h2" style="font-size:32px;max-width:720px">{{ __('Joint Responsibility in the Kuwaiti Education System') }}</h2>
                    <p style="font-size:17px;color:#DCEBF7;margin-top:12px;max-width:640px">{{ __('A critical study of why the education system is struggling: who is responsible, and who is holding reform back?') }}</p>
                </div>
                <a href="{{ localized_url('projects/8') }}" class="btn" style="background:#fff;color:#1B5FAA;position:relative">{{ __('Project details') }} <x-site.icon name="arrow" /></a>
            </div>
        </div>
    </section>

    {{-- ===== Kids corner ===== --}}
    <section style="padding:0 0 96px">
        <div class="wrap">
            <div class="kids rv">
                <div class="blob" style="width:200px;height:200px;top:-70px;right:-60px;background:#FFE9BD" aria-hidden="true"></div>
                <div class="blob" style="width:90px;height:90px;bottom:30px;right:38%;background:#DDEFFA" aria-hidden="true"></div>
                <div style="position:relative">
                    <span class="eyebrow" style="color:#8A5300">{{ __('Kids Corner') }}</span>
                    <h2 class="h2">{{ __('Illustrated stories for our children') }}</h2>
                    <p class="lead" style="color:#5E5141">{{ __('Illustrated Arabic stories published by the Society — to read together as a family and keep local memory alive.') }}</p>
                    <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center">
                        <a href="{{ localized_url('kids') }}" class="btn btn-primary" style="margin-top:24px">{{ __('Visit Kids Corner') }}</a>
                        <a href="https://play.google.com/store/apps/details?id=appinventor.ai_wael_hasan_618.KSAAC" class="play" aria-label="GET IT ON Google Play">
                            <x-site.icon name="store" size="22" />
                            <span style="display:flex;flex-direction:column;line-height:1.2;direction:ltr;text-align:left"><span style="font-size:10px;letter-spacing:.5px">GET IT ON</span> <span style="font-size:16px;font-weight:600">Google Play</span></span>
                        </a>
                    </div>
                </div>
                <div class="stories" style="position:relative">
                    @foreach ($stories as $story)
                        <x-site.story-card :story="$story" />
                    @endforeach
                </div>
                <div class="story-dots" aria-hidden="true">
                    @foreach ($stories as $story)
                        <span @class(['on' => $loop->first])></span>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- ===== Newsletter ===== --}}
    <section id="newsletter" style="padding:0 0 80px">
        <div class="wrap">
            <div class="nl rv">
                <svg class="nl-plane" width="220" height="120" viewBox="0 0 220 120" fill="none" aria-hidden="true">
                    <path d="M6 104c34-6 58-22 74-44s40-34 70-30" stroke="#9CC9E8" stroke-width="2" stroke-dasharray="5 7" stroke-linecap="round"></path>
                    <path d="M150 30l62-24-22 58-14-20-26-14z" stroke="#1B5FAA" stroke-width="2.2" stroke-linejoin="round" fill="#fff"></path>
                    <path d="M176 44l36-38" stroke="#1B5FAA" stroke-width="2.2" stroke-linecap="round"></path>
                </svg>
                <div class="dotgrid" aria-hidden="true"></div>
                <span class="nl-ic" aria-hidden="true"><x-site.icon name="mail" size="26" stroke-width="1.7" /></span>
                <h2 class="h2" style="text-align:center;font-size:28px;margin-top:12px !important">{{ __('Newsletter') }}</h2>
                <p class="lead" style="text-align:center;max-width:540px;margin-top:4px !important;font-size:16px">{{ __('Join our mailing list to receive the Society\'s new publications and issues of the Journal of Arab Children.') }}</p>
                {{-- shortcut: front-end only (js shows the thank-you note); store in NewsletterSubscriber in the dynamic pass. --}}
                <form class="nl-form" data-action="subscribe">
                    <label for="nl-email" class="sr">{{ __('Email') }}</label>
                    <input id="nl-email" name="email" type="email" spellcheck="false" required placeholder="{{ __('Your email address') }}" autocomplete="email">
                    <button type="submit" class="btn btn-primary" style="border:0;cursor:pointer;font-family:inherit">{{ __('Subscribe') }}</button>
                </form>
                <p class="nl-ok" hidden role="status">{{ __('Thank you — you\'re now subscribed to our newsletter.') }}</p>
            </div>
        </div>
    </section>

    {{-- ===== Partners (marquee) ===== --}}
    <section style="padding:0 0 56px">
        <div class="wrap">
            <div class="sec-head rv" style="justify-content:center;text-align:center">
                <div style="display:flex;flex-direction:column;align-items:center">
                    <span class="eyebrow">{{ __('Our partners') }}</span>
                    <h2 class="h2">{{ __('Partners and collaborators') }}</h2>
                    <p class="lead">{{ __('Local, Arab and international organizations the Society works with on research, publishing and conferences.') }}</p>
                </div>
            </div>
        </div>
        <x-site.marquee :label="__('Partners and collaborators')" fast>
            @foreach ($partners as $partner)
                <div class="partner" title="{{ $partner['name'] }}"><img src="{{ $partner['image'] }}" alt="{{ $partner['name'] }}" style="height:64px;width:auto;max-width:200px;object-fit:contain;display:block" width="{{ $partner['width'] }}" height="240" loading="lazy" decoding="async"></div>
            @endforeach
        </x-site.marquee>
    </section>

</x-layouts.site>

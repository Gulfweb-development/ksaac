{{-- Top utility bar: social links, site search, advanced search panel, language switch. --}}
@php $other = $lang === 'ar' ? 'en' : 'ar'; @endphp
<div class="util" role="region" aria-label="{{ __('Quick links') }}">
    <div class="wrap util-in">
        <x-site.social />
        <div class="util-tools">
            <label class="search"><span class="sr">{{ __('Search') }}</span>
                <x-site.icon name="search" size="15" stroke="#4A6178" />
                <input type="search" name="q" autocomplete="off" placeholder="{{ __('Search the site…') }}">
            </label>
            <div class="adv">
                <button type="button" class="adv-btn" aria-label="{{ __('Advanced search') }}" aria-expanded="false" title="{{ __('Advanced search') }}" data-action="adv">
                    <x-site.icon name="sliders" size="16" />
                </button>
                {{-- Searches the information center (LibraryController): q, section, year range, author. --}}
                <form class="adv-panel" hidden role="search" aria-label="{{ __('Advanced search') }}" method="get" action="{{ localized_url('library') }}">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px">
                        <strong style="font-size:16px;font-weight:600">{{ __('Advanced search') }}</strong>
                        <button type="button" class="adv-x" aria-label="{{ __('Close') }}" data-action="adv">
                            <x-site.icon name="close" size="16" />
                        </button>
                    </div>
                    <div class="afield">
                        <label for="as-q">{{ __('Keyword') }}</label>
                        <input id="as-q" name="q" autocomplete="off" type="search" placeholder="{{ __('e.g. early childhood') }}">
                    </div>
                    <div class="afield">
                        <label for="as-sec">{{ __('Section') }}</label>
                        <select id="as-sec" name="section">
                            <option value="">{{ __('All sections') }}</option>
                            <option value="news">{{ __('News') }}</option>
                            <option value="publications">{{ __('Society Publications') }}</option>
                            <option value="events">{{ __('Conferences') }}</option>
                            <option value="projects">{{ __('Society Projects') }}</option>
                            <option value="kids">{{ __('Kids Corner') }}</option>
                            {{-- No journal option: the journal's articles live on its own site, not in this catalogue. --}}
                        </select>
                    </div>
                    <div class="arow">
                        <div class="afield">
                            <label for="as-from">{{ __('From year') }}</label>
                            <input id="as-from" name="from" autocomplete="off" type="number" inputmode="numeric" min="1980" max="{{ now()->year }}" placeholder="1980">
                        </div>
                        <div class="afield">
                            <label for="as-to">{{ __('To year') }}</label>
                            <input id="as-to" name="to" autocomplete="off" type="number" inputmode="numeric" min="1980" max="{{ now()->year }}" placeholder="{{ now()->year }}">
                        </div>
                    </div>
                    <div class="afield">
                        <label for="as-author">{{ __('Author or editor') }}</label>
                        <input id="as-author" name="author" autocomplete="off" type="text" placeholder="{{ __('Author name (publications)') }}">
                    </div>
                    <div style="display:flex;gap:8px;margin-top:4px">
                        <button type="submit" class="btn btn-primary" style="flex:1;justify-content:center;border:0;cursor:pointer;font-family:inherit;min-height:44px">{{ __('Search') }}</button>
                        <button type="reset" class="btn btn-ghost" style="cursor:pointer;font-family:inherit;min-height:44px">{{ __('Clear') }}</button>
                    </div>
                </form>
            </div>
            <a href="{{ alternate_locale_url() }}" hreflang="{{ $other }}" lang="{{ $other }}" style="display:inline-flex;align-items:center;gap:6px;font-weight:500;color:#2A4560">
                <x-site.icon name="globe" size="15" />
                {{ $other === 'en' ? 'English' : 'العربية' }}
            </a>
        </div>
    </div>
</div>

{{-- Share + copy link + print row (detail pages). Behaviour: [data-share] / [data-print] in js/site/pages.js. --}}
<div class="share">
    <b><x-site.icon name="share" /> {{ __('Share:') }}</b>
    <a href="#" data-share="x" aria-label="{{ __('Share on X') }}">X</a>
    <a href="#" data-share="facebook" aria-label="{{ __('Share on Facebook') }}">f</a>
    <a href="#" data-share="whatsapp" aria-label="{{ __('Share on WhatsApp') }}">W</a>
    <a href="#" data-share="linkedin" aria-label="{{ __('Share on LinkedIn') }}">in</a>
    <button type="button" data-share="copy" aria-label="{{ __('Copy page link') }}"><x-site.icon name="link" /></button>
    <span class="copied" role="status" hidden>{{ __('Link copied') }}</span>
    <button type="button" class="print-btn" data-print aria-label="{{ __('Print page') }}"><x-site.icon name="print" /> {{ __('Print') }}</button>
</div>

{{-- Google Analytics 4 tag. Put <x-ga4 /> in the <head> of the public site layouts; renders nothing while GA4 is off. --}}
@if ($id = app(\App\Settings\AnalyticsSettings::class)->ga4Id())
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $id }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', @js($id), { anonymize_ip: true });
    </script>
@endif

{{-- Purchase request page: three steps, then the Livewire form with order summary and bank details (components/site/⚡purchase-form). --}}
<x-layouts.site :title="__('Purchase publications')" :description="__('Transfer the order amount to the Society\'s account, then send the form with the deposit receipt and we will contact you to confirm the order and delivery.')">
    <x-site.page-hero :crumbs="[__('Society Publications') => localized_url('publications'), __('Purchase request') => null]" ring>
        <h1 class="page-title">{{ __('Purchase publications') }}</h1>
        <p class="page-sub">{{ __('Transfer the order amount to the Society\'s account, then send the form with the deposit receipt and we will contact you to confirm the order and delivery.') }}</p>
    </x-site.page-hero>

    <section class="sec sec-tight">
        <div class="wrap">
            <ol class="steps rv">
                <li><span>1</span><div><b>{{ __('Choose the book') }}</b><small>{{ __('Select the title and the quantity you need.') }}</small></div></li>
                <li><span>2</span><div><b>{{ __('Transfer the amount') }}</b><small>{{ __('To the Society\'s bank account shown on this page.') }}</small></div></li>
                <li><span>3</span><div><b>{{ __('Send the form') }}</b><small>{{ __('With the deposit receipt, and we will contact you to confirm.') }}</small></div></li>
            </ol>
            <livewire:site.purchase-form />
        </div>
    </section>
</x-layouts.site>

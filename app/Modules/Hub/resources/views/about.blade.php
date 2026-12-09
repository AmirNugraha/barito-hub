<x-hub::layouts.public :title="__('catalog.about_title').' · '.config('app.name')">
    <article class="max-w-3xl">
        <h1 class="text-2xl font-bold text-emerald-900 dark:text-emerald-200">{{ __('catalog.about_title') }}</h1>
        <p class="mt-4 text-slate-700 dark:text-slate-200">{{ __('catalog.about_intro') }}</p>

        <h2 class="mt-6 text-lg font-semibold">{{ __('catalog.about_how_title') }}</h2>
        <ul class="mt-2 list-disc space-y-1 pl-6 text-slate-700 dark:text-slate-200">
            @foreach (__('catalog.about_how') as $item)
                <li>{{ $item }}</li>
            @endforeach
        </ul>

        <h2 class="mt-6 text-lg font-semibold">{{ __('catalog.about_help_title') }}</h2>
        <p class="mt-2 text-slate-700 dark:text-slate-200">{{ __('catalog.about_help') }}</p>

        <section id="privasi" aria-labelledby="privasi-judul" class="mt-10 border-t border-slate-200 pt-6 text-slate-700 dark:border-slate-800 dark:text-slate-200">
            <h2 id="privasi-judul" class="text-xl font-bold text-emerald-900 dark:text-emerald-200">{{ __('privacy.title') }}</h2>
            <p class="mt-3">{{ __('privacy.intro') }}</p>

            <h3 class="mt-5 font-semibold text-slate-900 dark:text-slate-100">{{ __('privacy.controller_title') }}</h3>
            <p class="mt-1">{{ __('privacy.controller', ['institution' => $identity->name]) }}</p>

            <h3 class="mt-5 font-semibold text-slate-900 dark:text-slate-100">{{ __('privacy.data_title') }}</h3>
            <ul class="mt-1 list-disc space-y-1 pl-6">
                @foreach (__('privacy.data') as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>

            <h3 class="mt-5 font-semibold text-slate-900 dark:text-slate-100">{{ __('privacy.purpose_title') }}</h3>
            <ul class="mt-1 list-disc space-y-1 pl-6">
                @foreach (__('privacy.purpose') as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
            <p class="mt-2">{{ __('privacy.legal_basis') }}</p>

            <h3 class="mt-5 font-semibold text-slate-900 dark:text-slate-100">{{ __('privacy.location_title') }}</h3>
            <p class="mt-1">{{ __('privacy.location') }}</p>

            <h3 class="mt-5 font-semibold text-slate-900 dark:text-slate-100">{{ __('privacy.retention_title') }}</h3>
            <ul class="mt-1 list-disc space-y-1 pl-6">
                @foreach (__('privacy.retention', $retention) as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>

            <h3 class="mt-5 font-semibold text-slate-900 dark:text-slate-100">{{ __('privacy.security_title') }}</h3>
            <p class="mt-1">{{ __('privacy.security') }}</p>

            <h3 class="mt-5 font-semibold text-slate-900 dark:text-slate-100">{{ __('privacy.rights_title') }}</h3>
            <ul class="mt-1 list-disc space-y-1 pl-6">
                @foreach (__('privacy.rights') as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
            <p class="mt-2">{{ __('privacy.rights_how') }}</p>

            <h3 class="mt-5 font-semibold text-slate-900 dark:text-slate-100">{{ __('privacy.breach_title') }}</h3>
            <p class="mt-1">{{ __('privacy.breach') }}</p>

            <h3 class="mt-5 font-semibold text-slate-900 dark:text-slate-100">{{ __('privacy.contact_title') }}</h3>
            <p class="mt-1 whitespace-pre-line">{{ $identity->supportContact ?? __('privacy.contact_fallback', ['institution' => $identity->name]) }}</p>

            @if ($identity->privacyUpdatedAt)
                <p class="mt-5 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('privacy.updated', ['date' => \Illuminate\Support\Carbon::parse($identity->privacyUpdatedAt)->translatedFormat('j F Y')]) }}
                </p>
            @endif
        </section>
    </article>
</x-hub::layouts.public>

<x-hub::layouts.public :title="__('catalog.about_title').' · '.config('app.name')">
    <article class="prose max-w-3xl dark:prose-invert">
        <h1 class="text-2xl font-bold text-emerald-900 dark:text-emerald-200">{{ __('catalog.about_title') }}</h1>
        <p class="mt-4 text-slate-700 dark:text-slate-200">{{ __('catalog.about_intro') }}</p>

        <h2 class="mt-6 text-lg font-semibold">{{ __('catalog.about_how_title') }}</h2>
        <ul class="mt-2 list-disc space-y-1 pl-6 text-slate-700 dark:text-slate-200">
            @foreach (__('catalog.about_how') as $item)
                <li>{{ $item }}</li>
            @endforeach
        </ul>

        <h2 class="mt-6 text-lg font-semibold">{{ __('catalog.about_privacy_title') }}</h2>
        <p class="mt-2 text-slate-700 dark:text-slate-200">{{ __('catalog.about_privacy') }}</p>

        <h2 class="mt-6 text-lg font-semibold">{{ __('catalog.about_help_title') }}</h2>
        <p class="mt-2 text-slate-700 dark:text-slate-200">{{ __('catalog.about_help') }}</p>
    </article>
</x-hub::layouts.public>

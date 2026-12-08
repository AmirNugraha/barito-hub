@php
    /** @var \App\Modules\Hub\Catalog\CatalogAnnouncement $announcement */
    $styles = [
        'info' => 'border-sky-300 bg-sky-50 text-sky-950 dark:border-sky-700 dark:bg-sky-950 dark:text-sky-50',
        'warning' => 'border-amber-300 bg-amber-50 text-amber-950 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-50',
        'danger' => 'border-red-300 bg-red-50 text-red-950 dark:border-red-700 dark:bg-red-950 dark:text-red-50',
    ];
@endphp
<div role="status" class="rounded-lg border px-4 py-3 {{ $styles[$announcement->level] ?? $styles['info'] }}">
    <p class="flex items-start gap-2 font-semibold">
        <x-heroicon-o-megaphone class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
        <span>{{ $announcement->title }}</span>
    </p>
    @if ($announcement->body)
        <p class="mt-1 whitespace-pre-line pl-7 text-sm">{{ $announcement->body }}</p>
    @endif
    @if ($announcement->endsAt)
        <p class="mt-1 pl-7 text-xs">{{ __('catalog.announcement_until', ['date' => $announcement->endsAt]) }}</p>
    @endif
</div>

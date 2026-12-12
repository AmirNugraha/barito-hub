@if ($status !== null)
    <span
        class="inline-flex size-2.5 shrink-0 rounded-full {{ $status === 'up' ? 'bg-emerald-500' : 'bg-rose-500' }}"
        role="img"
        aria-label="{{ __('catalog.health.'.$status) }}"
        title="{{ __('catalog.health.'.$status) }}"
        data-health="{{ $status }}"
    ></span>
@endif

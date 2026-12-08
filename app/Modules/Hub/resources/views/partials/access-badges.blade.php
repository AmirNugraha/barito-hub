{{-- Penanda aturan akses: gembok = wajib login, gedung = hanya jaringan kantor. --}}
@if ($requiresLogin || $officeOnly)
    <span class="inline-flex items-center gap-1.5">
        @if ($requiresLogin)
            <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-800 dark:bg-slate-800 dark:text-slate-100" title="{{ __('catalog.requires_login') }}">
                <x-heroicon-o-lock-closed class="size-3.5" aria-hidden="true" />
                <span class="sr-only sm:not-sr-only">{{ __('catalog.requires_login_short') }}</span>
            </span>
        @endif
        @if ($officeOnly)
            <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-950 dark:bg-amber-900 dark:text-amber-50" title="{{ __('catalog.office_only') }}">
                <x-heroicon-o-building-office-2 class="size-3.5" aria-hidden="true" />
                <span class="sr-only sm:not-sr-only">{{ __('catalog.office_only_short') }}</span>
            </span>
        @endif
    </span>
@endif

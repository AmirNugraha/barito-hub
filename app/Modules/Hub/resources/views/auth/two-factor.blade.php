<x-hub::layouts.public :title="__('login.two_factor.title').' · '.config('app.name')">
    <div class="mx-auto flex max-w-md flex-col gap-4 rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <h1 class="text-xl font-bold">{{ __('login.two_factor.title') }}</h1>
        <p class="text-sm text-slate-700 dark:text-slate-200">{{ __('login.two_factor.intro') }}</p>

        <form method="POST" action="{{ route('login.two-factor.store') }}" class="flex flex-col gap-4" novalidate>
            @csrf

            @error('code')
                <p class="rounded-lg bg-red-50 p-3 text-sm text-red-800 dark:bg-red-950 dark:text-red-200" role="alert">{{ $message }}</p>
            @enderror

            <label class="flex flex-col gap-1 text-sm font-medium">
                {{ __('login.two_factor.code') }}
                <input type="text" name="code" required autocomplete="one-time-code" inputmode="text" autofocus maxlength="30"
                    class="rounded-lg border border-slate-300 px-3 py-2 text-base tracking-widest focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-700 dark:border-slate-700 dark:bg-slate-950">
            </label>
            <p class="text-xs text-slate-600 dark:text-slate-300">{{ __('login.two_factor.recovery_hint') }}</p>

            <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                {{ __('login.two_factor.submit') }}
            </button>
        </form>

        <a href="{{ route('login') }}" class="self-start text-sm text-emerald-800 underline underline-offset-4 dark:text-emerald-200">{{ __('login.two_factor.cancel') }}</a>
    </div>
</x-hub::layouts.public>

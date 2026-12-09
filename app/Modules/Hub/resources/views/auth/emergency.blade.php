<x-hub::layouts.public :title="__('login.emergency.title').' · '.config('app.name')">
    <div class="mx-auto flex max-w-md flex-col gap-4 rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <h1 class="text-xl font-bold">{{ __('login.emergency.title') }}</h1>
        <p class="text-sm text-slate-700 dark:text-slate-200">{{ __('login.emergency.intro') }}</p>

        <form method="POST" action="{{ route('login.emergency.store') }}" class="flex flex-col gap-4" novalidate>
            @csrf

            @if ($errors->any())
                <p class="rounded-lg bg-red-50 p-3 text-sm text-red-800 dark:bg-red-950 dark:text-red-200" role="alert">{{ $errors->first() }}</p>
            @endif

            <label class="flex flex-col gap-1 text-sm font-medium">
                {{ __('login.emergency.email') }}
                <input type="email" name="email" value="{{ old('email') }}" required autocomplete="username" autofocus
                    class="rounded-lg border border-slate-300 px-3 py-2 text-base focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-700 dark:border-slate-700 dark:bg-slate-950">
            </label>

            <label class="flex flex-col gap-1 text-sm font-medium">
                {{ __('login.emergency.password') }}
                <input type="password" name="password" required autocomplete="current-password"
                    class="rounded-lg border border-slate-300 px-3 py-2 text-base focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-700 dark:border-slate-700 dark:bg-slate-950">
            </label>

            <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                {{ __('login.emergency.submit') }}
            </button>
        </form>
    </div>
</x-hub::layouts.public>

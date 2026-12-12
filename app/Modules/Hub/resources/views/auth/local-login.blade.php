@php
    /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Shared\Models\User> $accounts */
    /** @var \App\Modules\Hub\Auth\LocalLogin $local */
    $current = auth()->user();
@endphp
<x-hub::layouts.public :title="__('login.local.title').' · '.config('app.name')">
    <div class="mx-auto flex max-w-5xl flex-col gap-4">
        <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100" role="note">
            <p class="font-semibold">{{ __('login.local.warning_title') }}</p>
            <p>{{ __('login.local.warning') }}</p>
        </div>

        <h1 class="text-xl font-bold">{{ __('login.local.title') }}</h1>
        <p class="text-slate-700 dark:text-slate-200">{{ __('login.local.intro') }}</p>

        @if ($current)
            <p class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-900 dark:bg-emerald-950 dark:text-emerald-100" role="status">
                {{ __('login.local.current', ['name' => $current->name]) }}
            </p>
        @endif

        @if ($errors->any())
            <p class="rounded-lg bg-red-50 p-3 text-sm text-red-800 dark:bg-red-950 dark:text-red-200" role="alert">{{ $errors->first() }}</p>
        @endif

        @if ($accounts->isEmpty())
            <p class="rounded-lg border border-dashed border-slate-300 p-4 text-sm dark:border-slate-700">{!! __('login.local.empty') !!}</p>
        @else
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <tr>
                            <th scope="col" class="px-4 py-3">{{ __('login.local.columns.account') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('login.local.columns.role') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('login.local.columns.unit') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('login.local.columns.code') }}</th>
                            <th scope="col" class="px-4 py-3"><span class="sr-only">{{ __('login.local.columns.action') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach ($accounts as $account)
                            @php($code = $local->currentCode($account))
                            <tr>
                                <td class="px-4 py-3">
                                    <span class="font-medium">{{ $account->name }}</span>
                                    <span class="block text-xs text-slate-600 dark:text-slate-400">{{ $account->email }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    {{ $account->roles->pluck('name')->map(fn (string $role): string => __('hub.roles.'.$role))->implode(', ') }}
                                    @unless ($account->is_active)
                                        <span class="ml-1 rounded bg-slate-200 px-1.5 py-0.5 text-xs dark:bg-slate-700">{{ __('login.local.inactive') }}</span>
                                    @endunless
                                </td>
                                <td class="px-4 py-3">{{ $account->unit?->name ?? '-' }}</td>
                                <td class="px-4 py-3 font-mono text-base tracking-widest" data-totp="{{ $code ? 'ya' : 'tidak' }}">{{ $code ?? '-' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('login.local.store') }}">
                                        @csrf
                                        <input type="hidden" name="account" value="{{ $account->public_id }}">
                                        <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 text-sm font-semibold text-white hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                                            {{ __('login.local.submit') }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-slate-600 dark:text-slate-300">{{ __('login.local.code_hint') }}</p>
        @endif
    </div>
</x-hub::layouts.public>

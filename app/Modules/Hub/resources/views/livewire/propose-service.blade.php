<div class="flex flex-col gap-6">
    <section aria-labelledby="judul-usulan" class="flex flex-col gap-2">
        <h1 id="judul-usulan" class="text-2xl font-bold text-emerald-900 sm:text-3xl dark:text-emerald-200">{{ __('proposals.title') }}</h1>
        <p class="max-w-2xl text-slate-600 dark:text-slate-300">{{ __('proposals.intro') }}</p>
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        <form wire:submit="submit" class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-lg font-semibold">{{ __('proposals.form_title') }}</h2>

            @if ($sent)
                <p role="status" class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-900 dark:bg-emerald-950 dark:text-emerald-100">{{ __('proposals.submitted') }}</p>
            @endif

            <p class="text-sm text-slate-600 dark:text-slate-300">
                <span class="font-medium">{{ __('proposals.unit') }}:</span>
                {{ $unitName ?? __('proposals.no_unit') }}
            </p>

            <div class="flex flex-col gap-1">
                <label for="usulan-judul" class="text-sm font-medium">{{ __('proposals.fields.title') }}</label>
                <input id="usulan-judul" type="text" wire:model="title" maxlength="150" required
                    class="rounded-lg border border-slate-300 px-3 py-2 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-700 dark:border-slate-700 dark:bg-slate-950"
                    @error('title') aria-invalid="true" aria-describedby="galat-judul" @enderror>
                @error('title') <p id="galat-judul" class="text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
            </div>

            <div class="flex flex-col gap-1">
                <label for="usulan-deskripsi" class="text-sm font-medium">{{ __('proposals.fields.description') }}</label>
                <textarea id="usulan-deskripsi" wire:model="description" rows="5" maxlength="2000" required aria-describedby="bantu-deskripsi"
                    class="rounded-lg border border-slate-300 px-3 py-2 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-700 dark:border-slate-700 dark:bg-slate-950"
                    @error('description') aria-invalid="true" @enderror></textarea>
                <p id="bantu-deskripsi" class="text-xs text-slate-500">{{ __('proposals.fields.description_help') }}</p>
                @error('description') <p class="text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
            </div>

            <div class="flex flex-col gap-1">
                <label for="usulan-tautan" class="text-sm font-medium">{{ __('proposals.fields.reference_url') }}</label>
                <input id="usulan-tautan" type="url" wire:model="reference_url" maxlength="500" aria-describedby="bantu-tautan"
                    class="rounded-lg border border-slate-300 px-3 py-2 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-700 dark:border-slate-700 dark:bg-slate-950"
                    @error('reference_url') aria-invalid="true" @enderror>
                <p id="bantu-tautan" class="text-xs text-slate-500">{{ __('proposals.fields.reference_url_help') }}</p>
                @error('reference_url') <p class="text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
            </div>

            <div>
                <button type="submit" wire:loading.attr="disabled"
                    class="rounded-lg bg-emerald-700 px-4 py-2 font-semibold text-white hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2 disabled:opacity-60">
                    {{ __('proposals.submit') }}
                </button>
            </div>
        </form>

        <section aria-labelledby="judul-usulan-saya" class="flex flex-col gap-3">
            <h2 id="judul-usulan-saya" class="text-lg font-semibold">{{ __('proposals.mine') }}</h2>

            @forelse ($proposals as $proposal)
                <article wire:key="usulan-{{ $proposal->id }}" class="flex flex-col gap-1 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-start justify-between gap-3">
                        <h3 class="font-semibold">{{ $proposal->title }}</h3>
                        <span @class([
                            'shrink-0 rounded-full px-2 py-0.5 text-xs font-medium',
                            'bg-amber-100 text-amber-900' => $proposal->status === \App\Modules\Hub\Enums\ProposalStatus::Submitted,
                            'bg-emerald-100 text-emerald-900' => $proposal->status === \App\Modules\Hub\Enums\ProposalStatus::Accepted,
                            'bg-rose-100 text-rose-900' => $proposal->status === \App\Modules\Hub\Enums\ProposalStatus::Rejected,
                        ])>{{ $proposal->status->getLabel() }}</span>
                    </div>
                    <p class="text-xs text-slate-500">{{ __('proposals.sent_at') }} {{ $proposal->created_at?->format('d-m-Y H:i') }}</p>
                    @if ($proposal->review_note)
                        <p class="text-sm text-slate-700 dark:text-slate-200"><span class="font-medium">{{ __('proposals.review_note') }}:</span> {{ $proposal->review_note }}</p>
                    @endif
                </article>
            @empty
                <p class="rounded-lg border border-dashed border-slate-300 bg-white p-6 text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">{{ __('proposals.empty') }}</p>
            @endforelse
        </section>
    </div>
</div>

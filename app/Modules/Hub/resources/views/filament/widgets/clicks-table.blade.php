<x-filament-widgets::widget>
    <x-filament::section :heading="$heading">
        @if ($rows === [])
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('stats.empty') }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-start text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-white/10">
                            <th scope="col" class="py-2 pe-3 text-start font-semibold">{{ $labelHeading }}</th>
                            <th scope="col" class="px-3 py-2 text-end font-semibold">{{ __('stats.columns.total') }}</th>
                            <th scope="col" class="px-3 py-2 text-end font-semibold">{{ __('stats.columns.allowed') }}</th>
                            <th scope="col" class="ps-3 py-2 text-end font-semibold">{{ __('stats.columns.denied') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr class="border-b border-gray-100 last:border-0 dark:border-white/5">
                                <td class="py-2 pe-3">{{ $row['label'] }}</td>
                                <td class="px-3 py-2 text-end tabular-nums">{{ number_format($row['total'], 0, ',', '.') }}</td>
                                <td class="px-3 py-2 text-end tabular-nums">{{ number_format($row['allowed'], 0, ',', '.') }}</td>
                                <td class="ps-3 py-2 text-end tabular-nums">{{ number_format($row['denied'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

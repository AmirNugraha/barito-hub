{{-- Polling 60 detik: hosting tanpa WebSocket (CLAUDE.md). --}}
<x-filament-widgets::widget wire:poll.60s>
    <x-filament::section :heading="$heading" :description="$description">
        @if ($rows === [])
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('reports.dashboard.empty') }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-start text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-white/10">
                            @foreach ($headings as $index => $label)
                                <th scope="col" @class(['py-2 px-3 font-semibold', 'text-start ps-0' => $index === 0, 'text-end' => $index > 0 && is_numeric($rows[0][$index] ?? null), 'text-start' => $index > 0 && ! is_numeric($rows[0][$index] ?? null)])>{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr class="border-b border-gray-100 last:border-0 dark:border-white/5">
                                @foreach ($row as $index => $value)
                                    @if (is_int($value) || is_float($value))
                                        <td class="px-3 py-2 text-end tabular-nums">{{ number_format($value, is_float($value) && floor($value) != $value ? 2 : 0, ',', '.') }}</td>
                                    @else
                                        <td @class(['py-2 px-3', 'ps-0' => $index === 0])>{{ $value }}</td>
                                    @endif
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

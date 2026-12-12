<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('bmn.labels.title') }} - {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #111827; background: #f3f4f6; }
        .toolbar { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.75rem 1.25rem; background: #fff; border-bottom: 1px solid #e5e7eb; }
        .toolbar h1 { margin: 0; font-size: 1rem; }
        .toolbar p { margin: 0; font-size: 0.8rem; color: #4b5563; }
        .toolbar button { padding: 0.5rem 1rem; border: 0; border-radius: 0.375rem; background: #047857; color: #fff; font-weight: 600; cursor: pointer; }
        .sheet { display: grid; grid-template-columns: repeat(3, 1fr); gap: 4mm; padding: 8mm; max-width: 210mm; margin: 0 auto; background: #fff; }
        .label { display: flex; gap: 3mm; align-items: center; padding: 3mm; border: 1px dashed #9ca3af; border-radius: 2mm; break-inside: avoid; page-break-inside: avoid; }
        .label img { width: 24mm; height: 24mm; flex: none; }
        .label .code { font-family: ui-monospace, "Cascadia Mono", monospace; font-weight: 700; font-size: 11pt; }
        .label .name { font-size: 8.5pt; line-height: 1.25; margin-top: 1mm; }
        .label .where { font-size: 7.5pt; color: #4b5563; margin-top: 1mm; }
        .label .org { font-size: 6.5pt; color: #6b7280; margin-top: 1.5mm; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .sheet { padding: 0; max-width: none; }
            @page { size: A4; margin: 8mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <h1>{{ __('bmn.labels.title') }}</h1>
            <p>{{ __('bmn.labels.count', ['count' => count($labels)]) }} &middot; {{ __('bmn.labels.hint') }}</p>
        </div>
        <button type="button" id="print-labels">{{ __('bmn.labels.print') }}</button>
    </div>

    <main class="sheet">
        @foreach ($labels as $label)
            <div class="label">
                <img src="{{ $label['qr'] }}" alt="QR {{ $label['code'] }}">
                <div>
                    <div class="code">{{ $label['code'] }}</div>
                    <div class="name">{{ \Illuminate\Support\Str::limit($label['name'], 60) }}</div>
                    <div class="where">{{ $label['location'] }}</div>
                    <div class="org">{{ config('app.name') }}</div>
                </div>
            </div>
        @endforeach
    </main>

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        document.getElementById('print-labels').addEventListener('click', () => window.print());
    </script>
</body>
</html>

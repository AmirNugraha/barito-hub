<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{{ $code }} · {{ config('app.name') }}</title>
        <style>
            body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: #f8fafc; color: #0f172a; }
            main { max-width: 32rem; margin: 1.5rem; padding: 2rem; background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; }
            .code { color: #047857; font-weight: 700; letter-spacing: .05em; }
            h1 { font-size: 1.25rem; margin: .5rem 0; }
            p { color: #334155; line-height: 1.6; }
            a { color: #047857; font-weight: 600; }
            @media (prefers-color-scheme: dark) { body { background: #020617; color: #f1f5f9; } main { background: #0f172a; border-color: #1e293b; } p { color: #cbd5e1; } .code, a { color: #6ee7b7; } }
        </style>
    </head>
    <body>
        <main role="main">
            <div class="code">{{ $code }}</div>
            <h1>{{ __('errors.'.($messageKey ?? $code).'.title') }}</h1>
            <p>{{ __('errors.'.($messageKey ?? $code).'.body') }}</p>
            <p><a href="{{ url('/') }}">{{ __('errors.home') }}</a></p>
        </main>
    </body>
</html>

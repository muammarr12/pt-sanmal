@php
    $sanmalAppearanceCookie = '';
    try {
        $sanmalAppearanceCookie = strtolower(trim((string) request()->cookie('sanmal-appearance')));
    } catch (\Throwable) {
        $sanmalAppearanceCookie = '';
    }

    $isDarkCookie = $sanmalAppearanceCookie === 'dark';
    $appName = config('app.name', 'SanMal Calibration Laboratory');

    $homeUrl = '/';
    try {
        if (\Illuminate\Support\Facades\Route::has('dashboard')) {
            $homeUrl = route('dashboard');
        }
    } catch (\Throwable) {
        $homeUrl = '/';
    }

    $accentTone = $tone ?? 'amber';
    $primaryType = $primary ?? 'home';
    $primaryText = $primaryLabel ?? 'Kembali ke dashboard';
    $secondaryType = $secondary ?? null;
    $secondaryText = $secondaryLabel ?? 'Halaman sebelumnya';
@endphp
<!DOCTYPE html>
<html lang="id" @if ($isDarkCookie) class="dark" style="color-scheme: dark" @endif>
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ $title }} - {{ $appName }}</title>
    <link rel="icon" href="/favicon.ico?v=3" sizes="any" />
    <link rel="icon" href="/favicon.png?v=3" type="image/png" sizes="192x192" />
    <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=3" />
    <script>
        (function () {
            var d = document.documentElement;
            var stored = null;
            try { stored = localStorage.getItem('flux.appearance'); } catch (e) { stored = null; }
            var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            var isDark = stored === 'dark' || (!stored && prefersDark);
            if (isDark) {
                d.classList.add('dark');
                d.style.colorScheme = 'dark';
            }
        })();
    </script>
    <style>
        *, *::before, *::after { box-sizing: border-box; }

        :root {
            color-scheme: light;
            --err-page: #FAFBFC;
            --err-card: #ffffff;
            --err-border: #DFE6EC;
            --err-border-strong: #cbd5e1;
            --err-text: #0f172a;
            --err-text-secondary: #334155;
            --err-muted: #475569;
            --err-brand: #0e3b6b;
            --err-brand-hover: #0a2a4e;
            --err-amber: #e7a007;
            --err-danger: #bd1f1f;
            --err-focus: #0e3b6b;
            --err-logo-bg: transparent;
            --err-logo-pad: 0px;
        }

        .dark {
            color-scheme: dark;
            --err-page: #080d1a;
            --err-card: #0f172a;
            --err-border: #1e2e44;
            --err-border-strong: #2c405c;
            --err-text: #e6edf5;
            --err-text-secondary: #cbd5e1;
            --err-muted: #8b9db1;
            --err-brand: #3b82c4;
            --err-brand-hover: #2d6ca8;
            --err-amber: #e7a007;
            --err-danger: #ef4444;
            --err-focus: #60a5fa;
            --err-logo-bg: #f8fcff;
            --err-logo-pad: 6px 12px;
        }

        body {
            margin: 0;
            min-height: 100dvh;
            background-color: var(--err-page);
            color: var(--err-text);
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 24px 20px;
        }

        @media (min-width: 640px) {
            body {
                padding: 36px 48px;
            }
        }

        .err-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .err-brand-link {
            display: inline-flex;
            align-items: center;
            background: var(--err-logo-bg);
            padding: var(--err-logo-pad);
            border-radius: 8px;
            text-decoration: none;
        }

        .err-brand-link:focus-visible {
            outline: 2px solid var(--err-focus);
            outline-offset: 4px;
        }

        .err-brand-logo {
            display: block;
            height: 32px;
            width: auto;
            object-fit: contain;
        }

        .err-main {
            width: 100%;
            max-width: 460px;
            margin: 40px auto;
            text-align: center;
        }

        .err-reticle {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 108px;
            height: 108px;
            margin-bottom: 22px;
        }

        .err-reticle svg {
            position: absolute;
            inset: 0;
            width: 108px;
            height: 108px;
        }

        .err-code {
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-variant-numeric: tabular-nums;
            font-size: 26px;
            font-weight: 700;
            letter-spacing: -0.03em;
            color: var(--err-brand);
        }

        .err-code--danger {
            color: var(--err-danger);
        }

        .err-title {
            margin: 0 0 10px 0;
            font-size: 22px;
            line-height: 1.25;
            font-weight: 700;
            letter-spacing: -0.015em;
            text-wrap: balance;
            color: var(--err-text);
        }

        @media (min-width: 640px) {
            .err-title {
                font-size: 26px;
            }
        }

        .err-message {
            margin: 0 0 28px 0;
            font-size: 14px;
            line-height: 1.65;
            text-wrap: balance;
            color: var(--err-text-secondary);
        }

        @media (min-width: 640px) {
            .err-message {
                font-size: 15px;
            }
        }

        .err-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
        }

        .err-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.2;
            padding: 11px 20px;
            border-radius: 8px;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
        }

        .err-btn:focus-visible {
            outline: 2px solid var(--err-focus);
            outline-offset: 2px;
        }

        .err-btn--primary {
            background-color: var(--err-brand);
            color: #ffffff;
            border: 1px solid transparent;
        }

        .err-btn--primary:hover {
            background-color: var(--err-brand-hover);
        }

        .err-btn--secondary {
            background-color: var(--err-card);
            color: var(--err-text);
            font-weight: 500;
            border: 1px solid var(--err-border-strong);
        }

        .err-btn--secondary:hover {
            border-color: var(--err-brand);
        }

        @media (max-width: 480px) {
            .err-btn {
                width: 100%;
            }
        }

        .err-footer {
            text-align: center;
            font-size: 12px;
            color: var(--err-muted);
        }
    </style>
</head>
<body>
    <header class="err-header">
        <a href="{{ $homeUrl }}" class="err-brand-link" aria-label="{{ $appName }}">
            <img src="/images/logo-sanmal.png" alt="{{ $appName }}" class="err-brand-logo" />
        </a>
    </header>

    <main class="err-main" role="main">
        <div class="err-reticle" aria-hidden="true">
            <svg viewBox="0 0 108 108" fill="none">
                <circle cx="54" cy="54" r="46" stroke="var(--err-border-strong)" stroke-width="1" stroke-dasharray="3 4" />
                <line
                    x1="54" y1="2" x2="54" y2="14"
                    stroke="{{ $accentTone === 'danger' ? 'var(--err-danger)' : 'var(--err-amber)' }}"
                    stroke-width="2"
                    stroke-linecap="round"
                />
                <line x1="54" y1="94" x2="54" y2="106" stroke="var(--err-border-strong)" stroke-width="1.5" stroke-linecap="round" />
                <line x1="2" y1="54" x2="14" y2="54" stroke="var(--err-border-strong)" stroke-width="1.5" stroke-linecap="round" />
                <line x1="94" y1="54" x2="106" y2="54" stroke="var(--err-border-strong)" stroke-width="1.5" stroke-linecap="round" />
            </svg>
            <span class="err-code {{ $accentTone === 'danger' ? 'err-code--danger' : '' }}">{{ $code }}</span>
        </div>

        <h1 class="err-title">{{ $title }}</h1>
        <p class="err-message">{{ $message }}</p>

        <div class="err-actions">
            @if ($primaryType === 'reload')
                <button type="button" onclick="window.location.reload()" class="err-btn err-btn--primary">{{ $primaryText }}</button>
            @else
                <a href="{{ $homeUrl }}" class="err-btn err-btn--primary">{{ $primaryText }}</a>
            @endif

            @if ($secondaryType === 'back')
                <button type="button" onclick="window.history.back()" class="err-btn err-btn--secondary">{{ $secondaryText }}</button>
            @elseif ($secondaryType === 'home')
                <a href="{{ $homeUrl }}" class="err-btn err-btn--secondary">{{ $secondaryText }}</a>
            @endif
        </div>
    </main>

    <footer class="err-footer">
        © {{ date('Y') }} {{ $appName }}
    </footer>
</body>
</html>

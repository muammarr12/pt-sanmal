<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

{{-- Prevent dark mode flash (FOUC): apply background before CSS/JS loads --}}
<style>
    html, body {
        background-color: #FAFBFC;
    }
    @media (prefers-color-scheme: dark) {
        html, body { background-color: #080d1a; }
    }
    html.dark, html.dark body { background-color: #080d1a; }
    html.light, html.light body { background-color: #FAFBFC; }
</style>

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])

@fluxAppearance

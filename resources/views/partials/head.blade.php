<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

{{-- Prevent dark-mode FOUC: apply appearance class + critical dark tokens before any paint.
     In Vite dev mode CSS is injected via JS (non-blocking), so without these inline
     rules the browser paints light-coloured surfaces for a single frame on first visit. --}}
<script>
    (function() {
        var d = document.documentElement;
        try { var p = localStorage.getItem('flux.appearance'); } catch(e) { var p = null; }
        if (p === 'dark' || (!p && matchMedia('(prefers-color-scheme:dark)').matches)) {
            d.classList.add('dark');
            d.style.colorScheme = 'dark';
        }
    })();
</script>
<style>
    /* Critical dark-mode tokens — duplicated from app.css so the browser has
       correct surface/text colours before the full Vite CSS bundle arrives. */
    .dark {
        color-scheme: dark;
        --sanmal-surface-page: #080d1a;
        --sanmal-surface-sidebar: #0b1120;
        --sanmal-surface-primary: #0f172a;
        --sanmal-surface-card: #0f172a;
        --sanmal-surface-secondary: #162234;
        --sanmal-border: #1e2e44;
        --sanmal-text-primary: #e6edf5;
        --sanmal-text-secondary: #94a3b8;
        --sanmal-text-muted: #8b9db1;
        --color-sanmal-surface-page: #080d1a;
        --color-sanmal-surface-sidebar: #0b1120;
        --color-sanmal-surface-primary: #0f172a;
        --color-sanmal-surface-card: #0f172a;
        --color-sanmal-surface-secondary: #162234;
        --color-sanmal-border: #1e2e44;
        --color-sanmal-text-primary: #e6edf5;
    }
    /* Fallback body background when Tailwind utilities haven't loaded yet. */
    .dark body { background-color: #080d1a; color: #e6edf5; }
    .dark [data-flux-sidebar] { background-color: #0b1120; color: #e6edf5; }
    .dark [data-flux-main] { background-color: #080d1a; color: #e6edf5; }
</style>

@fluxAppearance

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])

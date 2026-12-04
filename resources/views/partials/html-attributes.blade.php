{{-- Atribut <html> yang mengandung tema. Cookie sanmal-appearance ditulis
     oleh pre-script di partials/head dan oleh helper tema di app.js.
     Nilai di-whitelist agar atribut class tidak bisa diinjeksi. --}}
@php($sanmalAppearanceCookie = strtolower(trim((string) request()->cookie('sanmal-appearance'))))
@php($sanmalHtmlThemeAttributes = $sanmalAppearanceCookie === 'dark' ? 'class="dark" style="color-scheme: dark"' : '')
{!! $sanmalHtmlThemeAttributes !!}

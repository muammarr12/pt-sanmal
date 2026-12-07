<?php

test('dark neutral hover and focus selectors use valid CSS escaping', function () {
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)
        ->toContain('.dark .dialect-admin .hover\:bg-zinc-50:hover')
        ->toContain('.dark .dialect-employee .hover\:bg-zinc-100:hover')
        ->toContain('.dark .dialect-admin .focus-visible\:outline-blue-600:focus-visible');
});

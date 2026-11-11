<?php

test('css contains layered shadows and mobile dock tokens', function () {
    $css = file_get_contents(resource_path('css/app.css'));
    expect($css)->toContain('--shadow-sanmal-card')
        ->toContain('--shadow-sanmal-hover')
        ->toContain('--shadow-sanmal-dock');
});

<?php

namespace Tests\Feature\Deployment;

use Tests\Support\ReleasePackage;

test('release_archive_contains_runtime_files_and_production_vendor', function () {
    $entries = ReleasePackage::entries();

    expect($entries)->toContain('sanmal/artisan')
        ->and($entries)->toContain('sanmal/composer.json')
        ->and($entries)->toContain('sanmal/composer.lock')
        ->and($entries)->toContain('sanmal/vendor/autoload.php')
        ->and($entries)->toContain('sanmal/app/Http/Controllers/AdminEmployeeController.php')
        ->and($entries)->toContain('sanmal/bootstrap/app.php')
        ->and($entries)->toContain('sanmal/config/app.php')
        ->and($entries)->toContain('sanmal/routes/web.php')
        ->and($entries)->toContain('sanmal/database/migrations')
        ->and($entries)->toContain('sanmal/storage/framework/cache')
        ->and($entries)->toContain('sanmal/storage/framework/sessions')
        ->and($entries)->toContain('sanmal/storage/framework/views')
        ->and($entries)->toContain('sanmal/storage/logs')
        ->and($entries)->toContain('sanmal/storage/app/private')
        ->and($entries)->toContain('sanmal/storage/app/public');

    $composerLock = json_decode((string) file_get_contents(base_path('composer.lock')), true);

    expect($composerLock['packages-dev'] ?? [])->not->toBeEmpty();
});

test('release_archive_contains_compiled_vite_manifest_and_assets', function () {
    $entries = ReleasePackage::entries();

    expect($entries)->toContain('sanmal/public/build/manifest.json');

    $manifest = json_decode(
        (string) file_get_contents(base_path('public/build/manifest.json')),
        true
    );

    expect($manifest)->toBeArray()->not->toBeEmpty();

    $missing = [];

    foreach ($manifest as $entry) {
        $asset = $entry['file'] ?? null;

        if (! is_string($asset)) {
            continue;
        }

        if (! in_array('sanmal/public/build/'.$asset, $entries, true)) {
            $missing[] = $asset;
        }
    }

    expect($missing)->toBe([]);

    expect($entries)->not->toContain('sanmal/public/hot');
});

test('release_archive_excludes_environment_secrets_and_development_artifacts', function () {
    $entries = ReleasePackage::entries();

    foreach ($entries as $entry) {
        expect($entry)->not->toMatch('#(^|/)\.env(\.|$)#');
        expect($entry)->not->toContain('node_modules/');
        // Hanya direktori tests milik aplikasi yang dilarang; paket vendor
        // tetap boleh menyertakan berkas test miliknya sendiri.
        expect($entry)->not->toContain('sanmal/tests/');
        expect($entry)->not->toContain('/.git/');
        expect($entry)->not->toContain('/storage/logs/laravel.log');
        expect($entry)->not->toContain('/bootstrap/cache/config.php');
        expect($entry)->not->toContain('/.phpunit.result.cache');
        expect($entry)->not->toContain('/test-results/');
        expect($entry)->not->toContain('/e2e/baseline-shots/');
        expect($entry)->not->toContain('sanmal/.agents/');
        expect($entry)->not->toContain('sanmal/.superpowers/');
    }
});

test('release_archive_keeps_writable_framework_directories_empty', function () {
    $entries = ReleasePackage::entries();

    $writableDirectories = [
        'sanmal/storage/framework/cache',
        'sanmal/storage/framework/testing',
        'sanmal/storage/framework/views',
        'sanmal/storage/framework/sessions',
    ];

    foreach ($writableDirectories as $directory) {
        $unexpected = array_filter(
            $entries,
            fn (string $entry): bool => str_starts_with($entry, $directory.'/')
                && ! str_ends_with($entry, '/.gitignore')
                // Subdirektori kosong yang memang disiapkan untuk runtime.
                && $entry !== 'sanmal/storage/framework/cache/data'
        );

        expect($unexpected)->toBe([], "Direktori writable {$directory} harus kosong pada arsip rilis.");
    }
});

test('release_archive_keeps_private_application_files_outside_public_root', function () {
    $entries = ReleasePackage::entries();

    foreach ($entries as $entry) {
        if (! str_starts_with($entry, 'sanmal/public/') && ! str_starts_with($entry, 'public_html/')) {
            continue;
        }

        expect($entry)->not->toContain('sanmal/public/vendor/')
            ->and($entry)->not->toContain('sanmal/public/app/')
            ->and($entry)->not->toContain('sanmal/public/storage/')
            ->and($entry)->not->toContain('sanmal/public/.env')
            ->and($entry)->not->toContain('public_html/vendor/')
            ->and($entry)->not->toContain('public_html/app/')
            ->and($entry)->not->toContain('public_html/storage/');
    }

    expect($entries)->toContain('public_html/index.php')
        ->and($entries)->toContain('public_html/.htaccess');
});

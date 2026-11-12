<?php

namespace Tests\Feature\Deployment;

use RuntimeException;
use Tests\TestCase;
use ZipArchive;

/**
 * Memoizes the built release archive inside one PHP process so the four
 * package assertions inspect the same artifact instead of rebuilding it.
 */
final class ReleasePackage
{
    private static ?string $archive = null;

    public static function archivePath(): string
    {
        if (self::$archive !== null) {
            return self::$archive;
        }

        $repository = base_path();
        $output = sys_get_temp_dir().'/sanmal-release-package-test-'.getmypid().'.zip';

        $process = proc_open(
            ['bash', 'scripts/build-release.sh', $output],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $repository
        );

        if (! is_resource($process)) {
            throw new RuntimeException('Gagal menjalankan scripts/build-release.sh.');
        }

        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $status = proc_close($process);

        if ($status !== 0) {
            throw new RuntimeException("Build release gagal (exit {$status}).\n{$stdout}\n{$stderr}");
        }

        if (! is_file($output)) {
            throw new RuntimeException('Build release selesai tanpa menghasilkan arsip ZIP.');
        }

        return self::$archive = $output;
    }

    /**
     * @return array<int, string>
     */
    public static function entries(): array
    {
        $zip = new ZipArchive;
        $result = $zip->open(self::archivePath());

        if ($result !== true) {
            throw new RuntimeException('Arsip release tidak dapat dibuka.');
        }

        $entries = [];

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);

            if ($name !== false) {
                $entries[] = rtrim($name, '/');
            }
        }

        $zip->close();

        return $entries;
    }

    public static function extractTo(string $destination): void
    {
        $zip = new ZipArchive;

        if ($zip->open(self::archivePath()) !== true) {
            throw new RuntimeException('Arsip release tidak dapat dibuka untuk ekstraksi.');
        }

        $zip->extractTo($destination);
        $zip->close();
    }
}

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

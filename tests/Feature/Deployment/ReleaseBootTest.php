<?php

namespace Tests\Feature\Deployment;

use RuntimeException;
use Tests\Support\ReleasePackage;
use Tests\TestCase;

/**
 * Verifikasi layout ekstraksi cPanel dan boot runtime aplikasi rilis
 * tanpa Node.js maupun Composer di sisi server.
 */
test('release extraction keeps the document root free of application internals', function () {
    $destination = sys_get_temp_dir().'/sanmal-release-boot-'.getmypid().'-'.uniqid();

    mkdir($destination, 0777, true);

    ReleasePackage::extractTo($destination);

    $documentRoot = $destination.'/public_html';

    file_put_contents('/tmp/opencode/boot-debug.txt', "destination=".$destination." entries=".json_encode(scandir($documentRoot) ?: [])." archive=".ReleasePackage::archivePath()."\n", FILE_APPEND);

    expect(is_dir($documentRoot))->toBeTrue()
        ->and(is_dir($destination.'/sanmal'))->toBeTrue()
        ->and(is_file($documentRoot.'/index.php'))->toBeTrue()
        ->and(is_file($documentRoot.'.htaccess'))->toBeTrue()
        ->and(is_file($destination.'/sanmal/public/index.php'))->toBeTrue()
        ->and(is_file($destination.'/sanmal/vendor/autoload.php'))->toBeTrue()
        ->and(is_file($destination.'/sanmal/public/build/manifest.json'))->toBeTrue();

    // Document root hanya boleh berisi entry point + .htaccess.
    $rootEntries = array_values(array_diff(scandir($documentRoot) ?: [], ['.', '..']));
    sort($rootEntries);

    expect($rootEntries)->toBe(['.htaccess', 'index.php']);

    // Sumber aplikasi, vendor, dan penyimpanan privat berada di luar document root.
    expect(is_dir($destination.'/sanmal/app'))->toBeTrue()
        ->and(is_dir($destination.'/sanmal/vendor'))->toBeTrue()
        ->and(is_dir($destination.'/sanmal/storage/app/private'))->toBeTrue()
        ->and(file_exists($destination.'/sanmal/.env'))->toBeFalse();

    unlink($documentRoot.'/index.php');
    unlink($documentRoot.'.htaccess');
    rmdir($documentRoot);
});

test('release boots with only php, the production autoloader, and the compiled vite manifest', function () {
    $destination = sys_get_temp_dir().'/sanmal-release-boot-'.getmypid().'-'.uniqid();

    mkdir($destination, 0777, true);

    ReleasePackage::extractTo($destination);

    $appRoot = $destination.'/sanmal';

    // Lingkungan uji disediakan oleh test, bukan disertakan dalam arsip.
    file_put_contents($appRoot.'/.env', implode(PHP_EOL, [
        'APP_NAME=SanMal',
        'APP_ENV=testing',
        'APP_KEY=base64:'.base64_encode(random_bytes(32)),
        'APP_URL=http://localhost',
        'APP_DEBUG=false',
        'APP_LOCALE=id',
        'APP_TIMEZONE=Asia/Makassar',
        'DB_CONNECTION=sqlite',
        'DB_DATABASE='.$appRoot.'/database/testing.sqlite',
        'CACHE_STORE=array',
        'SESSION_DRIVER=array',
        'QUEUE_CONNECTION=sync',
        'MAIL_MAILER=array',
        'FILESYSTEM_DISK=local',
        'BCRYPT_ROUNDS=4',
    ]).PHP_EOL);

    touch($appRoot.'/database/testing.sqlite');

    $bootScript = $appRoot.'/boot-check.php';
    file_put_contents($bootScript, <<<'PHP'
<?php

$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$manifestPath = public_path('build/manifest.json');
$manifest = file_exists($manifestPath) ? json_decode((string) file_get_contents($manifestPath), true) : null;

echo json_encode([
    'laravel' => $app->version(),
    'manifest_exists' => is_array($manifest) && $manifest !== [],
    'hot_exists' => file_exists(public_path('hot')),
    'asset_url' => asset('build/manifest.json'),
]);
PHP);

    // PATH tanpa node/npm composer agar ketergantungan server terlihat jelas.
    $environment = [
        'PATH' => '/usr/bin:/bin',
        'HOME' => (string) getenv('HOME'),
        'APP_ENV' => 'testing',
    ];

    $process = proc_open(
        ['php', $bootScript],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        $appRoot,
        $environment
    );

    if (! is_resource($process)) {
        throw new RuntimeException('Gagal menjalankan skrip boot.');
    }

    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $status = proc_close($process);

    expect($status)->toBe(0, "Boot gagal: {$stderr}");

    $payload = json_decode(trim($stdout), true);

    expect($payload)->toBeArray()
        ->and($payload['laravel'])->not->toBeEmpty()
        ->and($payload['manifest_exists'])->toBeTrue()
        ->and($payload['hot_exists'])->toBeFalse()
        ->and($payload['asset_url'])->toStartWith('http')
        ->and($payload['asset_url'])->not->toContain('vite');

    unlink($bootScript);
    unlink($appRoot.'/.env');
    unlink($appRoot.'/database/testing.sqlite');
});

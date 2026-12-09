<?php

use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Http\Middleware\TrustHosts;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException;

beforeEach(function () {
    Request::setTrustedHosts([]);

    Route::get('/_test/client-ip', fn (Request $request): string => $request->ip());
    Route::get('/_test/host', fn (Request $request): string => $request->getHost());
});

afterEach(function () {
    Request::setTrustedHosts([]);
});

test('an untrusted client cannot spoof its address with a forwarded header', function () {
    $this->withHeader('X-Forwarded-For', '203.0.113.9')
        ->get('/_test/client-ip')
        ->assertOk()
        ->assertSee('127.0.0.1');
});

test('a configured trusted proxy forwards the client address', function () {
    TrustProxies::at(['127.0.0.1']);

    $this->withHeader('X-Forwarded-For', '203.0.113.9')
        ->get('/_test/client-ip')
        ->assertOk()
        ->assertSee('203.0.113.9');
});

test('the configured official host is accepted and absolute urls use that host', function () {
    config([
        'sanmal.trusted_host_pattern' => '^pegawai\.sanmal\.test$',
        'app.url' => 'http://pegawai.sanmal.test',
    ]);
    URL::forceRootUrl(config('app.url'));

    expect(trustHostRequest($this->app, 'http://pegawai.sanmal.test/_test/host'))
        ->toBe('pegawai.sanmal.test')
        ->and(parse_url(url('/dashboard'), PHP_URL_HOST))
        ->toBe('pegawai.sanmal.test');
});

test('an unknown host is rejected', function () {
    config(['sanmal.trusted_host_pattern' => '^pegawai\.sanmal\.test$']);

    expect(fn () => trustHostRequest($this->app, 'http://evil.test/_test/host'))
        ->toThrow(SuspiciousOperationException::class);
});

test('rotating forwarded headers from an untrusted client cannot bypass login throttling', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->withHeader('X-Forwarded-For', '203.0.113.'.$attempt)
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])
            ->assertSessionHasErrorsIn('email');
    }

    $this->withHeader('X-Forwarded-For', '203.0.113.99')
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])
        ->assertStatus(429);
});

test('the trusted host pattern is anchored and the proxy list is explicit', function () {
    expect(config('sanmal.trusted_host_pattern'))
        ->toBeString()
        ->toStartWith('^')
        ->toEndWith('$')
        ->and(config('sanmal.trusted_proxies'))
        ->toBeArray();
});

function trustHostRequest(Application $application, string $url): string
{
    $applicationWithoutTestBypass = Mockery::mock($application)->makePartial();
    $applicationWithoutTestBypass->shouldReceive('runningUnitTests')->andReturnFalse();

    $middleware = new TrustHosts($applicationWithoutTestBypass);
    TrustHosts::at(fn (): array => [config('sanmal.trusted_host_pattern')], false);
    $request = Request::create($url);

    return $middleware->handle($request, fn (Request $request): string => $request->getHost());
}

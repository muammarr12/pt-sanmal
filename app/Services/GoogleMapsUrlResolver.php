<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GoogleMapsUrlResolver
{
    private const MAX_REDIRECTS = 6;

    /**
     * @return list<array{latitude:float,longitude:float,label:string,source_label:string}>
     */
    public function resolve(string $url): ?array
    {
        if (self::isAllowedUrl($url) === false) {
            return null;
        }

        if (self::isShortUrl($url) === false) {
            return $this->uniqueCandidates($this->extractCandidates($url));
        }

        $originalUrl = $url;
        $currentUrl = $url;
        $visited = [];

        for ($redirect = 0; $redirect <= self::MAX_REDIRECTS; $redirect++) {
            if (isset($visited[$currentUrl])) {
                return null;
            }

            $visited[$currentUrl] = true;

            try {
                $response = Http::timeout(6)
                    ->withOptions(['allow_redirects' => false])
                    ->get($currentUrl);
            } catch (\Throwable) {
                return null;
            }

            if (in_array($response->status(), [301, 302, 303, 307, 308], true)) {
                $location = $response->header('Location');

                if (is_string($location) === false || $location === '' || $redirect === self::MAX_REDIRECTS) {
                    return null;
                }

                $nextUrl = $this->absoluteRedirectUrl($currentUrl, $location);

                if ($nextUrl === null || self::isAllowedUrl($nextUrl) === false) {
                    return null;
                }

                $currentUrl = $nextUrl;

                continue;
            }

            if ($response->successful() === false) {
                return null;
            }

            break;
        }

        $candidates = [
            ...$this->extractCandidates($currentUrl),
        ];

        if ($originalUrl !== $currentUrl) {
            $candidates = [
                ...$this->extractCandidates($originalUrl),
                ...$candidates,
            ];
        }

        return $this->uniqueCandidates($candidates);
    }

    private static function isShortUrl(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return in_array($host, ['maps.app.goo.gl', 'goo.gl'], true);
    }

    /**
     * @param list<array{latitude:float,longitude:float,label:string,source_label:string}> $candidates
     * @return list<array{latitude:float,longitude:float,label:string,source_label:string}>
     */
    private function uniqueCandidates(array $candidates): array
    {
        $unique = [];

        foreach ($candidates as $candidate) {
            $key = number_format($candidate['latitude'], 7, '.', '').','.number_format($candidate['longitude'], 7, '.', '');
            $unique[$key] ??= $candidate;
        }

        return array_values($unique);
    }

    public static function isAllowedUrl(string $url): bool
    {
        $parts = parse_url($url);

        if (is_array($parts) === false
            || strtolower($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user'])
            || isset($parts['pass'])
            || (isset($parts['port']) && (int) $parts['port'] !== 443)
        ) {
            return false;
        }

        $host = strtolower(rtrim($parts['host'] ?? '', '.'));

        return $host === 'maps.app.goo.gl'
            || $host === 'goo.gl'
            || $host === 'google.com'
            || str_ends_with($host, '.google.com')
            || $host === 'google.co.id'
            || str_ends_with($host, '.google.co.id');
    }

    private function absoluteRedirectUrl(string $baseUrl, string $location): ?string
    {
        if (str_starts_with($location, 'https://')) {
            return $location;
        }

        $base = parse_url($baseUrl);

        if (is_array($base) === false || isset($base['host']) === false) {
            return null;
        }

        $origin = 'https://'.$base['host'];

        if (str_starts_with($location, '//')) {
            return 'https:'.$location;
        }

        if (str_starts_with($location, '/')) {
            return $origin.$location;
        }

        $path = $base['path'] ?? '/';
        $directory = rtrim(str_replace('\\', '/', dirname($path)), '/');

        return $origin.($directory === '' ? '' : $directory).'/'.$location;
    }

    /**
     * @return list<array{latitude:float,longitude:float,label:string,source_label:string}>
     */
    private function extractCandidates(string $url): array
    {
        $parts = parse_url($url);

        if (is_array($parts) === false) {
            return [];
        }

        $path = rawurldecode($parts['path'] ?? '');
        $candidates = [];
        $segments = explode('!', $path);
        $pendingLabel = null;

        for ($index = 0; $index < count($segments); $index++) {
            $segment = $segments[$index];

            if (str_starts_with($segment, '2s')) {
                $pendingLabel = str_replace('+', ' ', rawurldecode(substr($segment, 2)));

                continue;
            }

            if (str_starts_with($segment, '3d') && isset($segments[$index + 1]) && str_starts_with($segments[$index + 1], '4d')) {
                $latitude = substr($segment, 2);
                $longitude = substr($segments[$index + 1], 2);

                $this->appendCandidate(
                    $candidates,
                    $latitude,
                    $longitude,
                    $pendingLabel ?: 'Tempat di Google Maps',
                    'Koordinat tempat',
                );

                $pendingLabel = null;
                $index++;
            }
        }

        if (preg_match_all('/@(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)/', $path, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $this->appendCandidate(
                    $candidates,
                    $match[1],
                    $match[2],
                    'Pusat tampilan peta',
                    'Pusat tampilan peta',
                );
            }
        }

        parse_str($parts['query'] ?? '', $query);

        foreach (['query', 'q', 'destination'] as $key) {
            if (isset($query[$key]) === false || is_string($query[$key]) === false) {
                continue;
            }

            if (preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*[,;]\s*(-?\d+(?:\.\d+)?)\s*$/', $query[$key], $match)) {
                $this->appendCandidate(
                    $candidates,
                    $match[1],
                    $match[2],
                    'Koordinat dari parameter URL',
                    'Parameter URL',
                );
            }
        }

        return $candidates;
    }

    /**
     * @param list<array{latitude:float,longitude:float,label:string,source_label:string}> $candidates
     */
    private function appendCandidate(array &$candidates, mixed $latitude, mixed $longitude, string $label, string $sourceLabel): void
    {
        if (is_numeric($latitude) === false || is_numeric($longitude) === false) {
            return;
        }

        $latitude = (float) $latitude;
        $longitude = (float) $longitude;

        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            return;
        }

        $candidates[] = [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'label' => mb_substr($label, 0, 160),
            'source_label' => $sourceLabel,
        ];
    }
}

<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\RateLimit as RateLimitConfig;

/**
 * Per-IP token-bucket rate limiting via CodeIgniter Throttler.
 */
class RateLimitFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $config  = config(RateLimitConfig::class);
        $profile = $this->resolveProfile($config, $arguments);
        $ip      = $request->getIPAddress() ?: 'unknown';
        $key     = md5($profile['bucket'] . '|' . $ip);

        $throttler = service('throttler');

        if ($throttler->check($key, $profile['capacity'], $profile['seconds']) === false) {
            $retryAfter = max(1, $throttler->getTokenTime());

            $response = service('response')
                ->setStatusCode(429)
                ->setHeader('Retry-After', (string) $retryAfter)
                ->setHeader('X-RateLimit-Limit', (string) $profile['capacity'])
                ->setHeader('X-RateLimit-Remaining', '0');

            $accept = strtolower($request->getHeaderLine('Accept'));
            $path   = trim((string) $request->getUri()->getPath(), '/');
            $wantsJson = str_contains($accept, 'application/json')
                || $request->isAJAX()
                || str_starts_with($path, 'webhooks/');

            if ($wantsJson) {
                return $response->setJSON([
                    'status'      => 429,
                    'error'       => 'Terlalu Banyak Permintaan',
                    'message'     => 'Batas permintaan terlampaui. Silakan coba lagi sebentar.',
                    'retry_after' => $retryAfter,
                ]);
            }

            $html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">'
                . '<meta name="viewport" content="width=device-width, initial-scale=1">'
                . '<title>Terlalu banyak permintaan</title>'
                . '<style>body{font-family:system-ui,sans-serif;background:#f3efe8;color:#1f1a16;'
                . 'display:grid;place-items:center;min-height:100vh;margin:0;padding:1.5rem;text-align:center}'
                . '.card{background:#fffdf9;border:1px solid #e4d9cb;border-radius:16px;padding:2rem;max-width:420px}'
                . 'h1{font-size:1.4rem;margin:0 0 .75rem}p{margin:0;color:#6e645a;line-height:1.5}</style></head><body>'
                . '<div class="card"><h1>Terlalu banyak permintaan</h1>'
                . '<p>Anda mencapai batas permintaan untuk situs ini. Mohon tunggu '
                . (int) $retryAfter . ' detik lalu coba lagi.</p></div></body></html>';

            return $response->setBody($html)->setHeader('Content-Type', 'text/html; charset=UTF-8');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    /**
     * @param list<string>|null $arguments
     * @return array{capacity:int,seconds:int,bucket:string}
     */
    protected function resolveProfile(RateLimitConfig $config, ?array $arguments): array
    {
        if ($arguments === null || $arguments === []) {
            return $config->profile('global');
        }

        $first = strtolower((string) $arguments[0]);

        if (in_array($first, ['global', 'auth', 'checkout', 'form', 'webhook'], true)) {
            return $config->profile($first);
        }

        // Allow throttle:60,60 (capacity, seconds)
        if (isset($arguments[0], $arguments[1]) && is_numeric($arguments[0]) && is_numeric($arguments[1])) {
            return [
                'capacity' => (int) $arguments[0],
                'seconds'  => (int) $arguments[1],
                'bucket'   => 'custom_' . $arguments[0] . '_' . $arguments[1],
            ];
        }

        return $config->profile('global');
    }
}

<?php

namespace Abdullmng\Distance\Support;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Throwable;

class HttpClientFactory
{
    /**
     * Create a Guzzle HTTP client configured with retry middleware from distance.retry config.
     */
    public static function create(array $clientConfig = [], ?HandlerStack $stack = null): Client
    {
        $stack ??= HandlerStack::create();

        $retryEnabled = (bool) config('distance.retry.enabled', true);
        $maxRetries = max(0, (int) config('distance.retry.times', 3));
        $baseSleepMs = max(0, (int) config('distance.retry.sleep', 100));

        if ($retryEnabled && $maxRetries > 0) {
            $stack->push(Middleware::retry(
                self::decider($maxRetries),
                self::delay($baseSleepMs)
            ));
        }

        $clientConfig['handler'] = $stack;

        return new Client($clientConfig);
    }

    private static function decider(int $maxRetries): callable
    {
        return function (
            int $retries,
            RequestInterface $request,
            ?ResponseInterface $response = null,
            ?Throwable $exception = null
        ) use ($maxRetries): bool {
            if ($retries >= $maxRetries) {
                return false;
            }

            if ($exception instanceof ConnectException) {
                return true;
            }

            if ($response !== null) {
                $status = $response->getStatusCode();

                return $status === 429 || $status >= 500;
            }

            return false;
        };
    }

    private static function delay(int $baseSleepMs): callable
    {
        return function (int $numberOfRetries, ?ResponseInterface $response = null) use ($baseSleepMs): int {
            if ($response !== null && $response->hasHeader('Retry-After')) {
                $retryAfter = $response->getHeaderLine('Retry-After');
                if (is_numeric($retryAfter)) {
                    return min((int) $retryAfter * 1000, 10000);
                }
            }

            return $baseSleepMs * (2 ** max(0, $numberOfRetries - 1));
        };
    }
}

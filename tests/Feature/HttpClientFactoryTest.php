<?php

namespace Abdullmng\Distance\Tests\Feature;

use Abdullmng\Distance\Support\HttpClientFactory;
use Abdullmng\Distance\Tests\TestCase;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\ServerException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;

class HttpClientFactoryTest extends TestCase
{
    public function test_retries_on_429_and_5xx_then_succeeds(): void
    {
        config()->set('distance.retry.enabled', true);
        config()->set('distance.retry.times', 3);
        config()->set('distance.retry.sleep', 1);

        $mock = new MockHandler([
            new Response(429, ['Retry-After' => '0']),
            new Response(503),
            new Response(200, [], 'ok'),
        ]);

        $client = HttpClientFactory::create([], HandlerStack::create($mock));
        $response = $client->get('https://example.test');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('ok', (string) $response->getBody());
        $this->assertSame(0, $mock->count());
    }

    public function test_retries_on_connect_exception(): void
    {
        config()->set('distance.retry.enabled', true);
        config()->set('distance.retry.times', 2);
        config()->set('distance.retry.sleep', 1);

        $mock = new MockHandler([
            new ConnectException('Timeout', new Request('GET', 'https://example.test')),
            new Response(200, [], 'recovered'),
        ]);

        $client = HttpClientFactory::create([], HandlerStack::create($mock));
        $response = $client->get('https://example.test');

        $this->assertSame('recovered', (string) $response->getBody());
    }

    public function test_does_not_retry_on_400_client_error(): void
    {
        config()->set('distance.retry.enabled', true);
        config()->set('distance.retry.times', 3);
        config()->set('distance.retry.sleep', 1);

        $mock = new MockHandler([
            new Response(400, [], 'bad request'),
            new Response(200, [], 'should not reach'),
        ]);

        $client = HttpClientFactory::create([], HandlerStack::create($mock));

        try {
            $client->get('https://example.test');
            $this->fail('Expected ClientException was not thrown.');
        } catch (ClientException $e) {
            $this->assertSame(400, $e->getResponse()->getStatusCode());
            $this->assertSame(1, $mock->count());
        }
    }

    public function test_does_not_retry_when_disabled(): void
    {
        config()->set('distance.retry.enabled', false);
        config()->set('distance.retry.times', 3);

        $mock = new MockHandler([
            new Response(500),
            new Response(200, [], 'should not reach'),
        ]);

        $client = HttpClientFactory::create([], HandlerStack::create($mock));

        $this->expectException(ServerException::class);
        $client->get('https://example.test');
    }
}

<?php

namespace JWorksUK\InstagramApi\Endpoints;

use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use JWorksUK\InstagramApi\WebSession;

trait StubsHttp
{
    /** @var array<int, array{request: \Psr\Http\Message\RequestInterface}> */
    protected array $sent = [];

    /**
     * A real Guzzle client that answers with the given bodies, in order, and records the requests.
     */
    protected function httpReturning(string ...$bodies): Client
    {
        $stack = HandlerStack::create(new MockHandler(array_map(fn ($b) => new Response(200, [], $b), $bodies)));
        $stack->push(Middleware::history($this->sent));

        return new Client(['handler' => $stack]);
    }

    /**
     * Like httpReturning(), but answers the web-session homepage request first.
     */
    protected function httpWithHome(string ...$bodies): Client
    {
        return $this->httpReturning($this->stub('home.html'), ...$bodies);
    }

    protected function stub(string $name): string
    {
        return file_get_contents(__DIR__ . '/../Stubs/' . $name);
    }

    protected function cookies(): CookieJar
    {
        return CookieJar::fromArray(['sessionid' => 'test', 'csrftoken' => 'csrf-test'], '.instagram.com');
    }

    protected function session(): WebSession
    {
        return WebSession::fromHtml($this->stub('home.html'));
    }

    protected function sentForm(int $i = 0): array
    {
        parse_str((string) $this->sent[$i]['request']->getBody(), $form);
        return $form;
    }
}

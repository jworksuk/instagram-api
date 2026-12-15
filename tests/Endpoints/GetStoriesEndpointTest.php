<?php

namespace JWorksUK\InstagramApi\Endpoints;

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Stream;
use JWorksUK\InstagramApi\Models\Story;
use PHPUnit\Framework\TestCase;
use GuzzleHttp\Cookie\CookieJar;
use Psr\Http\Message\ResponseInterface;

class GetStoriesEndpointTest extends TestCase
{
    use StubsHttp;

    public function testExecute(): void
    {
        $mockClient = $this->createStub(Client::class);
        $mockResponse = $this->createStub(ResponseInterface::class);
        $mockClient->method('request')->willReturn($mockResponse);
        $mockResponse->method('getBody')->willReturn(new Stream(
            fopen('data://text/plain,' . file_get_contents(__DIR__ . '/../Stubs/stories.json'), 'r')
        ));
        $cookieJar = $this->createStub(CookieJar::class);

        $endpoint = new GetStoriesEndpoint($mockClient, $cookieJar, $this->session());
        $stories = $endpoint->execute([12345]);

        /** @var Story $story2 */
        $story2 = $stories[1];

        $this->assertCount(11, $stories);

        $this->assertEquals(5, $story2->getId());
        $this->assertEquals(1, $story2->getUserId());
        $this->assertInstanceOf(\DateTime::class, $story2->getTakenAtDate());
        $this->assertNull($story2->getVideoUrl());
        $this->assertIsString($story2->getDisplayUrl());
        $this->assertIsString($story2->getTypeName());
        $this->assertCount(1, $story2->getMentions());
        $this->assertNull($story2->getLocationId());
    }

    public function testExecuteNoStories(): void
    {
        $mockClient = $this->createStub(Client::class);
        $mockResponse = $this->createStub(ResponseInterface::class);
        $mockClient->method('request')->willReturn($mockResponse);
        $mockResponse->method('getBody')->willReturn(new Stream(
            fopen('data://text/plain,' . file_get_contents(__DIR__ . '/../Stubs/stories-no-stories.json'), 'r')
        ));
        $cookieJar = $this->createStub(CookieJar::class);

        $endpoint = new GetStoriesEndpoint($mockClient, $cookieJar, $this->session());
        $stories = $endpoint->execute([12345]);
        $this->assertCount(0, $stories);
    }
}

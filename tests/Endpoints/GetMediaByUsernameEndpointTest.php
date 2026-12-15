<?php

namespace JWorksUK\InstagramApi\Endpoints;

use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Psr7\Stream;
use JWorksUK\InstagramApi\Models\Location;
use JWorksUK\InstagramApi\Models\Media;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

class GetMediaByUsernameEndpointTest extends TestCase
{
    use StubsHttp;

    public function testExecute(): void
    {
        $mockClient = $this->createStub(Client::class);
        $mockResponse = $this->createStub(ResponseInterface::class);
        $mockClient->method('request')->willReturn($mockResponse);
        $mockResponse->method('getBody')->willReturn(new Stream(
            fopen('data://text/plain,' . file_get_contents(__DIR__ . '/../Stubs/ishowspeed-media.json'), 'r')
        ));
        $cookieJar = $this->createStub(CookieJar::class);

        $endpoint = new GetMediaByUsernameEndpoint($mockClient, $cookieJar, $this->session());
        $mediaResponse = $endpoint->execute('ishowspeed');
        $mediaCollection = $mediaResponse->getMedias();

        $this->assertCount(3, $mediaCollection);

        $media1 = $mediaCollection[0];
        $this->assertEquals(3755902135901466905, $media1->getId());
        $this->assertEquals(1541770582, $media1->getUserId());
        $this->assertInstanceOf(\DateTime::class, $media1->getPostedAt());
        $this->assertIsString($media1->getThumbnailSrc());
        $this->assertIsString($media1->getDisplaySrc());
        $this->assertNull($media1->getVideoUrl());
        $this->assertEquals('DQfpRfNibEZ', $media1->getShortCode());
        $this->assertEquals('carousel', $media1->getTypeName());
        $this->assertEquals('https://www.instagram.com/p/DQfpRfNibEZ/', $media1->getLink());
        $this->assertEquals('black flash ⚡️💀', $media1->getCaption());
        $this->assertNull($media1->getLocation());
        $this->assertCount(8, $media1->getCarouselMedia());
        $this->assertNull($media1->getTaggedUsers());
        $this->assertNull($media1->getCoAuthors());
        $this->assertNull($media1->getMusic());

        /** @var Media $media3 */
        $media3 = $mediaCollection[2];
        $this->assertEquals(3733916692788107893, $media3->getId());
        $this->assertEquals(1541770582, $media3->getUserId());
        $this->assertInstanceOf(\DateTime::class, $media3->getPostedAt());
        $this->assertIsString($media3->getThumbnailSrc());
        $this->assertIsString($media3->getDisplaySrc());
        $this->assertNull($media3->getVideoUrl());
        $this->assertEquals('DPRiXLuiVp1', $media3->getShortCode());
        $this->assertEquals('carousel', $media3->getTypeName());
        $this->assertEquals('https://www.instagram.com/p/DPRiXLuiVp1/', $media3->getLink());
        $this->assertEquals('Thank you 🇺🇸', $media3->getCaption());
        $this->assertInstanceOf(Location::class, $media3->getLocation());
        $this->assertCount(19, $media3->getCarouselMedia());
        $this->assertNull($media3->getTaggedUsers());
        $this->assertNull($media3->getCoAuthors());
        $this->assertNull($media3->getMusic());

        /** @var Location $location */
        $location = $media3->getLocation();
        $this->assertEquals(102618861444715, $location->getId());
        $this->assertEquals('USA', $location->getName());
        $this->assertEquals(38.89459748583, $location->getLatitude());
        $this->assertEquals(-77.036781330782, $location->getLongitude());
    }

    public function testExecuteNoResponse(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('media not found');

        $mockClient = $this->createStub(Client::class);
        $mockResponse = $this->createStub(ResponseInterface::class);
        $mockClient->method('request')->willReturn($mockResponse);
        $mockResponse->method('getBody')->willReturn(new Stream(
            fopen('data://text/plain,{}', 'r')
        ));
        $cookieJar = $this->createStub(CookieJar::class);

        $endpoint = new GetMediaByUsernameEndpoint($mockClient, $cookieJar, $this->session());
        $endpoint->execute('ishowspeed');
    }
}

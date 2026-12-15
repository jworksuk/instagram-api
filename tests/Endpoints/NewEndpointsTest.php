<?php

namespace JWorksUK\InstagramApi\Endpoints;

use JWorksUK\InstagramApi\Client;
use JWorksUK\InstagramApi\Exceptions\InstagramException;
use JWorksUK\InstagramApi\Models\Comment;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NewEndpointsTest extends TestCase
{
    use StubsHttp;

    public function testGraphqlRequestShape(): void
    {
        $client = new Client($this->httpWithHome($this->stub('profile.json')), $this->cookies());
        $client->getProfileById(25025320);

        $request = $this->sent[1]['request'];
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('https://www.instagram.com/api/graphql', (string) $request->getUri());
        $this->assertSame('csrf-test', $request->getHeaderLine('x-csrftoken'));
        $this->assertSame(Endpoint::APP_ID, $request->getHeaderLine('x-ig-app-id'));

        $form = $this->sentForm(1);
        $this->assertSame(GetProfileByIdEndpoint::DOC_ID, $form['doc_id']);
        $this->assertSame('17841400000000001', $form['av']);
        $this->assertSame('dtsg-test-token', $form['fb_dtsg']);
        $this->assertSame('lsd-test-token', $form['lsd']);
        $this->assertSame('1', $form['__a']);
        $this->assertSame('1031234567', $form['__rev']);
        $this->assertSame('lsd-test-token', $request->getHeaderLine('x-fb-lsd'));
        $this->assertSame('PolarisProfilePageContentQuery', $form['fb_api_req_friendly_name']);
        $this->assertSame(
            ['id' => '25025320', 'enable_integrity_filters' => true] + GetProfileByIdEndpoint::RELAY_PROVIDERS,
            json_decode($form['variables'], true)
        );
    }

    public function testWebSessionIsLoadedOncePerClient(): void
    {
        $http = $this->httpWithHome($this->stub('profile.json'), $this->stub('profile.json'));
        $client = new Client($http, $this->cookies());
        $client->getProfileById(1);
        $client->getProfileById(2);

        $this->assertCount(3, $this->sent);
        $this->assertSame('GET', $this->sent[0]['request']->getMethod());
        $this->assertSame('17841400000000001', $client->getWebSession()->actorId);
    }

    public function testWebSessionJazoest(): void
    {
        $session = $this->session();
        $this->assertSame('2' . array_sum(array_map('ord', str_split('dtsg-test-token'))), $session->jazoest());
        $this->assertSame('7581234567890123456', $session->hsi);
        $this->assertSame('1797285000', $session->spinTime);
    }

    public function testLoggedOutPageThrows(): void
    {
        $this->expectException(InstagramException::class);
        $this->expectExceptionMessage('Could not read session tokens');
        $client = new Client($this->httpReturning('<html>logged out</html>'), $this->cookies());
        $client->getProfileById(1);
    }

    public function testWebAppErrorThrows(): void
    {
        $this->expectException(InstagramException::class);
        $this->expectExceptionMessage('Instagram error 1357054');
        $body = 'for (;;);{"__ar":1,"error":1357054,"errorSummary":"Request Couldn\'t be Processed","payload":null}';
        $client = new Client($this->httpWithHome($body), $this->cookies());
        $client->getProfileById(1);
    }

    public function testGetProfileById(): void
    {
        $client = new Client($this->httpWithHome($this->stub('profile.json')), $this->cookies());
        $profile = $client->getProfileById('25025320')->toArray();

        $this->assertSame(25025320, $profile['id']);
        $this->assertSame('instagram', $profile['username']);
        $this->assertSame(684211756, $profile['followers']);
        $this->assertSame(8664, $profile['media_count']);
        $this->assertTrue($profile['is_verified']);
        $this->assertSame('https://example.test/pic-hd.jpg', $profile['profile_picture_hd']);
    }

    public function testGetProfileResolvesUsernameFromHtml(): void
    {
        $html = '<html><script>{"page_id":"profilePage_25025320","profile_id":"25025320"}</script></html>';
        $http = $this->httpReturning($html, $this->stub('home.html'), $this->stub('profile.json'));
        $client = new Client($http, $this->cookies());

        $this->assertSame('instagram', $client->getProfile('instagram')->toArray()['username']);
        $this->assertSame('https://www.instagram.com/instagram/', (string) $this->sent[0]['request']->getUri());
        $this->assertSame('navigate', $this->sent[0]['request']->getHeaderLine('sec-fetch-mode'));
        $this->assertSame('navigate', $this->sent[1]['request']->getHeaderLine('sec-fetch-mode'));
        $this->assertSame('25025320', json_decode($this->sentForm(2)['variables'], true)['id']);
    }

    public function testGetProfileRejectsBadUsername(): void
    {
        $this->expectException(InstagramException::class);
        (new Client($this->httpReturning(), $this->cookies()))->getProfile('../accounts');
    }

    public function testGetMediaByShortCode(): void
    {
        $client = new Client($this->httpWithHome($this->stub('post-by-shortcode.json')), $this->cookies());
        $media = $client->getMediaDetail('https://www.instagram.com/p/DgqQpN8GCOh/?img_index=1');

        // Matches the variables instagram.com sends (captured Dec 2026).
        $this->assertSame(
            ['shortcode' => 'DgqQpN8GCOh', '__relay_internal__pv__PolarisLinksInMediaEnabledrelayprovider' => false],
            json_decode($this->sentForm(1)['variables'], true)
        );
        $this->assertSame(GetMediaByShortCodeEndpoint::DOC_ID, $this->sentForm(1)['doc_id']);
        $this->assertSame(4047120416355394465, $media->getId());
        $this->assertSame(25025320, $media->getUserId()); // `user` has only `id` in this query
        $this->assertSame('image', $media->getTypeName());
        $this->assertSame('https://example.test/640.jpg', $media->getThumbnailSrc());
        $this->assertSame('hello', $media->getCaption());
    }

    public function testGetMediaByLocationId(): void
    {
        $client = new Client($this->httpWithHome($this->stub('location-media.json')), $this->cookies());
        $response = $client->getMediaByLocationId(106078429431815, null, 6, 'ranked');

        $vars = json_decode($this->sentForm(1)['variables'], true);
        $this->assertSame('106078429431815', $vars['location_id']);
        $this->assertSame('ranked', $vars['tab']);
        $this->assertSame(6, $vars['first']);

        $this->assertSame('CURSOR', $response->getEndCursor());
        $media = $response->getMedias()->first();
        $this->assertSame('video', $media->getTypeName());
        // Every candidate is wider than 640px: falls back to the first instead of crashing.
        $this->assertSame('https://example.test/big.jpg', $media->getThumbnailSrc());
        $this->assertSame('London, United Kingdom', $media->getLocation()->getName());
    }

    public function testGetCommentsByShortCode(): void
    {
        $client = new Client($this->httpReturning($this->stub('comments.json')), $this->cookies());
        $response = $client->getCommentsByShortCode('DgqQpN8GCOh', 'PREV');

        $uri = $this->sent[0]['request']->getUri();
        $this->assertSame('/api/v1/media/4047120416355394465/comments/', $uri->getPath());
        parse_str($uri->getQuery(), $query);
        $this->assertSame('PREV', $query['min_id']);

        /** @var Comment $first */
        $first = $response->getComments()->first();
        $this->assertCount(2, $response->getComments());
        $this->assertSame(18000000000000001, $first->getId());
        $this->assertSame('first!', $first->getText());
        $this->assertSame('alice', $first->getOwnerUsername());
        $this->assertSame(111, $first->getOwnerId());
        $this->assertSame(1797200000, $first->getCreatedAt()->getTimestamp());
        $this->assertSame('{"cached_comments_cursor":"18000000000000002"}', $response->getEndCursor());
        $this->assertSame('cors', $this->sent[0]['request']->getHeaderLine('sec-fetch-mode'));
    }

    public function testGetCommentsLastPageHasNoCursor(): void
    {
        $body = '{"comments":[],"has_more_comments":false,"has_more_headload_comments":false,'
            . '"next_min_id":"{}","status":"ok"}';
        $client = new Client($this->httpReturning($body), $this->cookies());

        $this->assertNull($client->getCommentsByShortCode('DgqQpN8GCOh')->getEndCursor());
    }

    public function testHtmlResponseThrowsHelpfulError(): void
    {
        $this->expectException(InstagramException::class);
        $this->expectExceptionMessage('expected JSON, got HTML');
        $client = new Client($this->httpWithHome('<!DOCTYPE html><html></html>'), $this->cookies());
        $client->getMedia('instagram');
    }

    public function testGraphqlErrorThrows(): void
    {
        $this->expectException(InstagramException::class);
        $this->expectExceptionMessage('execution error');
        $body = '{"message":"invalid request","errors":[{"message":"execution error"}],"status":"fail"}';
        $client = new Client($this->httpWithHome($body), $this->cookies());
        $client->getStoriesByProfileIds([1]);
    }

    public function testRequireLoginThrows(): void
    {
        $this->expectException(InstagramException::class);
        $this->expectExceptionMessage('Please wait a few minutes');
        $body = '{"message":"Please wait a few minutes before you try again.","require_login":true}';
        $client = new Client($this->httpWithHome($body), $this->cookies());
        $client->getMediaByLocationId(1);
    }

    #[DataProvider('shortCodes')]
    public function testShortCodeToMediaId(string $shortCode, string $id): void
    {
        $this->assertSame($id, Endpoint::shortCodeToMediaId($shortCode));
    }

    public static function shortCodes(): array
    {
        return [
            'captured from instagram.com' => ['DgqQpN8GCOh', '4047120416355394465'],
            'single char' => ['B', '1'],
            'beyond 64-bit (2^78 - 1)' => ['_____________', '302231454903657293676543'],
        ];
    }
}

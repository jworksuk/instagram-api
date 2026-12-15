<?php

namespace JWorksUK\InstagramApi;

use GuzzleHttp\Client as GuzzleHttp;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Collection;
use JWorksUK\InstagramApi\Endpoints\Endpoint;
use JWorksUK\InstagramApi\Endpoints\GetCommentsByShortCodeEndpoint;
use JWorksUK\InstagramApi\Endpoints\GetMediaByLocationIdEndpoint;
use JWorksUK\InstagramApi\Endpoints\GetMediaByShortCodeEndpoint;
use JWorksUK\InstagramApi\Endpoints\GetMediaByUsernameEndpoint;
use JWorksUK\InstagramApi\Endpoints\GetProfileByIdEndpoint;
use JWorksUK\InstagramApi\Endpoints\GetProfileEndpoint;
use JWorksUK\InstagramApi\Endpoints\GetStoriesEndpoint;
use JWorksUK\InstagramApi\Exceptions\InstagramException;
use JWorksUK\InstagramApi\Models\Media;
use JWorksUK\InstagramApi\Models\Profile;
use JWorksUK\InstagramApi\Models\Story;
use JWorksUK\InstagramApi\Responses\CommentsResponse;
use JWorksUK\InstagramApi\Responses\MediaResponse;

/**
 * Client for instagram.com's private web API. Requests need the cookies of a logged-in
 * session (at least sessionid, ds_user_id and csrftoken).
 */
class Client
{
    const string USER_AGENT = Endpoint::USER_AGENT;
    const string LOCALE = Endpoint::LOCALE;

    protected ?WebSession $webSession = null;

    public function __construct(protected GuzzleHttp $httpClient, protected CookieJar $cookies)
    {
    }

    /**
     * Page tokens for GraphQL requests, loaded from the instagram.com homepage once per client.
     *
     * @throws InstagramException|GuzzleException
     */
    public function getWebSession(): WebSession
    {
        return $this->webSession ??= Endpoint::loadWebSession($this->httpClient, $this->cookies);
    }

    /**
     * @template T of Endpoint
     * @param class-string<T> $class
     * @return T
     */
    protected function endpoint(string $class): Endpoint
    {
        return new $class($this->httpClient, $this->cookies, fn () => $this->getWebSession());
    }

    /**
     * @throws InstagramException|GuzzleException
     */
    public function getProfile(string $username): Profile
    {
        return $this->endpoint(GetProfileEndpoint::class)->execute($username);
    }

    /**
     * @throws InstagramException|GuzzleException
     */
    public function getProfileById(int|string $instagramId): Profile
    {
        return $this->endpoint(GetProfileByIdEndpoint::class)->execute($instagramId);
    }

    /**
     * @param array<int|string> $profileId
     * @return Collection<int, Story>
     * @throws InstagramException|GuzzleException
     */
    public function getStoriesByProfileIds(array $profileId): Collection
    {
        return $this->endpoint(GetStoriesEndpoint::class)->execute($profileId);
    }

    /**
     * @throws InstagramException|GuzzleException
     */
    public function getMedia(string $username, ?string $endCursor = null, int $limit = 12): MediaResponse
    {
        return $this->endpoint(GetMediaByUsernameEndpoint::class)
            ->execute($username, $endCursor, $limit);
    }

    /**
     * @throws InstagramException|GuzzleException
     */
    public function getMediaByShortCode(string $shortCode): Media
    {
        return $this->endpoint(GetMediaByShortCodeEndpoint::class)->execute($shortCode);
    }

    /**
     * @throws InstagramException|GuzzleException
     * @deprecated use getMediaByShortCode()
     */
    public function getMediaDetail(string $mediaLink): Media
    {
        if (!preg_match('#/(?:p|reel|tv)/([A-Za-z0-9_-]+)#', $mediaLink, $matches)) {
            throw new InstagramException("Not a post link: $mediaLink");
        }

        return $this->getMediaByShortCode($matches[1]);
    }

    /**
     * @param string $tab 'ranked' (top posts) or 'recent'
     * @throws InstagramException|GuzzleException
     */
    public function getMediaByLocationId(
        int|string $locationId,
        ?string $endCursor = null,
        int $limit = 12,
        string $tab = 'recent'
    ): MediaResponse {
        return $this->endpoint(GetMediaByLocationIdEndpoint::class)
            ->execute($locationId, $endCursor, $limit, $tab);
    }

    /**
     * Instagram now decides the page size for comments, so $limit is ignored.
     *
     * @throws InstagramException|GuzzleException
     */
    public function getCommentsByShortCode(
        string $shortCode,
        ?string $endCursor = null,
        int $limit = 50
    ): CommentsResponse {
        return $this->endpoint(GetCommentsByShortCodeEndpoint::class)
            ->execute($shortCode, $endCursor);
    }

    public function getCookies(): CookieJar
    {
        return $this->cookies;
    }

    public function setCookies(CookieJar $cookies): void
    {
        $this->cookies = $cookies;
        $this->webSession = null;
    }
}

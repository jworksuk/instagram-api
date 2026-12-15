<?php

namespace JWorksUK\InstagramApi\Endpoints;

use GuzzleHttp\Exception\GuzzleException;
use JWorksUK\InstagramApi\Exceptions\InstagramException;
use JWorksUK\InstagramApi\Models\Profile;

/**
 * Look up a profile by username.
 *
 * Instagram removed the web_profile_info endpoint, so this reads the numeric profile id
 * from the profile page's HTML, then loads the profile by id.
 */
class GetProfileEndpoint extends Endpoint
{
    /**
     * @throws InstagramException|GuzzleException
     */
    public function execute(string $username): Profile
    {
        return (new GetProfileByIdEndpoint($this->httpClient, $this->cookies, $this->session))
            ->execute($this->resolveId($username));
    }

    /**
     * @throws InstagramException|GuzzleException
     */
    public function resolveId(string $username): string
    {
        if (!preg_match('/^[A-Za-z0-9._]{1,30}$/', $username)) {
            throw new InstagramException("Invalid username: $username");
        }

        $response = $this->httpClient->request('GET', self::WEB_BASE . $username . '/', [
            'cookies' => $this->getCookies(),
            'headers' => static::pageHeaders(),
        ]);

        $html = (string) $response->getBody();

        if (!preg_match('/"profile_id":"(\d+)"/', $html, $matches)) {
            throw new InstagramException(
                str_contains($html, '"pageID":"httpErrorPage"')
                    ? "profile not found: instagram.com served its error page for @$username"
                    : 'profile not found'
            );
        }

        return $matches[1];
    }
}

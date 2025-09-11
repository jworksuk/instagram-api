<?php

namespace JWorksUK\InstagramApi\Endpoints;

use GuzzleHttp\Client as GuzzleHttp;
use GuzzleHttp\Cookie\CookieJar;
use Random\RandomException;

abstract class Endpoint
{
    const string USER_AGENT = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36' .
    ' (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36';
    const string LOCALE = 'en-GB,en-US';
    const string API_BASE = 'https://www.instagram.com/graphql/query/';

    public function __construct(protected GuzzleHttp $httpClient, protected CookieJar $cookies)
    {
    }

    public function getCookies(): CookieJar
    {
        return $this->cookies;
    }

    public function setCookies(CookieJar $cookies): void
    {
        $this->cookies = $cookies;
    }

    /**
     * @throws RandomException
     */
    protected function getDefaultHeaders(): array
    {
        return [
            'user-agent'       => static::USER_AGENT,
            'accept-language'  => static::LOCALE,
            'x-requested-with' => 'XMLHttpRequest',
            'x-csrftoken' => $this->generateRandomString(),
            'x-root-field-name' => 'xdt_api__v1__feed__reels_media',
        ];
    }

    /**
     * @throws RandomException
     */
    protected function generateRandomString($length = 22): string
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ_';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[random_int(0, $charactersLength - 1)];
        }
        return $randomString;
    }
}

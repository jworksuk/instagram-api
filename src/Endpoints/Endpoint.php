<?php

namespace JWorksUK\InstagramApi\Endpoints;

use Closure;
use GuzzleHttp\Client as GuzzleHttp;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Exception\GuzzleException;
use JWorksUK\InstagramApi\Exceptions\InstagramException;
use JWorksUK\InstagramApi\WebSession;

abstract class Endpoint
{
    const string USER_AGENT = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36' .
    ' (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36';
    const string LOCALE = 'en-GB,en;q=0.9';
    const string WEB_BASE = 'https://www.instagram.com/';
    const string GRAPHQL_URL = 'https://www.instagram.com/api/graphql';
    const string REST_BASE = 'https://www.instagram.com/api/v1/';
    const string APP_ID = '936619743392459';
    const string ASBD_ID = '359341';

    /**
     * Feature-flag variables the query requires (`__relay_internal__pv__...`). Instagram answers
     * "missing_required_variable_value" without them. Copy them from the browser's request.
     */
    const array RELAY_PROVIDERS = [];

    /**
     * @param WebSession|Closure(): WebSession|null $session tokens for GraphQL requests;
     *        loaded from the instagram.com homepage on first use when null
     */
    public function __construct(
        protected GuzzleHttp $httpClient,
        protected CookieJar $cookies,
        protected WebSession|Closure|null $session = null,
    ) {
    }

    /**
     * @throws InstagramException|GuzzleException
     */
    public static function loadWebSession(GuzzleHttp $httpClient, CookieJar $cookies): WebSession
    {
        $response = $httpClient->request('GET', self::WEB_BASE, [
            'cookies' => $cookies,
            'headers' => static::pageHeaders(),
        ]);

        return WebSession::fromHtml((string) $response->getBody());
    }

    /**
     * @throws InstagramException|GuzzleException
     */
    protected function webSession(): WebSession
    {
        if ($this->session instanceof Closure) {
            $this->session = ($this->session)();
        }

        return $this->session ??= self::loadWebSession($this->httpClient, $this->cookies);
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
     * POST a persisted GraphQL query (identified by doc_id) and return the decoded `data` array.
     *
     * Instagram rotates doc_ids every few months. When a query starts failing with
     * "execution error", capture the current doc_id from instagram.com's network traffic.
     *
     * @throws InstagramException|GuzzleException
     */
    protected function graphql(string $friendlyName, string $docId, array $variables): array
    {
        $session = $this->webSession();

        $response = $this->httpClient->request('POST', self::GRAPHQL_URL, [
            'form_params' => $session->formFields() + [
                'fb_api_caller_class' => 'RelayModern',
                'fb_api_req_friendly_name' => $friendlyName,
                'server_timestamps' => 'true',
                'variables' => json_encode($variables + static::RELAY_PROVIDERS),
                'doc_id' => $docId,
            ],
            'cookies' => $this->getCookies(),
            'headers' => $this->getDefaultHeaders() + [
                'x-fb-friendly-name' => $friendlyName,
                'x-fb-lsd' => $session->lsd,
                'origin' => 'https://www.instagram.com',
            ],
        ]);

        $json = $this->decode((string) $response->getBody(), $friendlyName);

        if (!empty($json['errors']) && empty($json['data'])) {
            throw new InstagramException(
                "$friendlyName failed: " . ($json['errors'][0]['message'] ?? $json['message'] ?? 'unknown error')
            );
        }

        return $json['data'] ?? [];
    }

    /**
     * GET an /api/v1/ REST endpoint and return the decoded body.
     *
     * @throws InstagramException|GuzzleException
     */
    protected function rest(string $path, array $query = []): array
    {
        $response = $this->httpClient->request('GET', self::REST_BASE . ltrim($path, '/'), [
            'query' => $query,
            'cookies' => $this->getCookies(),
            'headers' => $this->getDefaultHeaders(),
        ]);

        return $this->decode((string) $response->getBody(), $path);
    }

    /**
     * @throws InstagramException
     */
    protected function decode(string $body, string $context): array
    {
        $json = json_decode(preg_replace('/^for \(;;\);/', '', $body), true);

        if (!is_array($json)) {
            // Instagram serves an HTML page instead of JSON when the session is not accepted.
            throw new InstagramException("$context: expected JSON, got HTML (session cookies missing or rejected?)");
        }

        // Web-app level errors, e.g. {"error":1357054,"errorSummary":"Your Request Couldn't be Processed"}
        if (isset($json['error']) && is_int($json['error'])) {
            throw new InstagramException(
                "$context: Instagram error {$json['error']}: " . ($json['errorSummary'] ?? 'unknown')
                . ' (session tokens rejected or request rejected as automated)'
            );
        }

        if (($json['require_login'] ?? false) === true) {
            throw new InstagramException("$context: " . ($json['message'] ?? 'login required'));
        }

        return $json;
    }

    /**
     * Headers of a browser opening a page. Without the sec-fetch "navigate" headers Instagram
     * serves its error page (pageID httpErrorPage) instead of the requested page.
     */
    public static function pageHeaders(): array
    {
        return [
            'user-agent' => static::USER_AGENT,
            'accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            'accept-language' => static::LOCALE,
            'sec-ch-ua' => '"Google Chrome";v="140", "Not/A)Brand";v="8", "Chromium";v="140"',
            'sec-ch-ua-mobile' => '?0',
            'sec-ch-ua-platform' => '"macOS"',
            'sec-fetch-dest' => 'document',
            'sec-fetch-mode' => 'navigate',
            'sec-fetch-site' => 'none',
            'sec-fetch-user' => '?1',
            'upgrade-insecure-requests' => '1',
        ];
    }

    protected function getDefaultHeaders(): array
    {
        $headers = [
            'user-agent' => static::USER_AGENT,
            'accept-language' => static::LOCALE,
            'x-ig-app-id' => self::APP_ID,
            'x-asbd-id' => self::ASBD_ID,
            'x-requested-with' => 'XMLHttpRequest',
            'referer' => self::WEB_BASE,
            // What the browser sends for the web app's own fetches; without them Instagram may
            // answer with an HTML page instead of JSON.
            'sec-fetch-site' => 'same-origin',
            'sec-fetch-mode' => 'cors',
            'sec-fetch-dest' => 'empty',
        ];

        // The CSRF header must match the csrftoken cookie; a random value is rejected.
        $csrf = $this->getCookies()->getCookieByName('csrftoken')?->getValue();
        if ($csrf) {
            $headers['x-csrftoken'] = $csrf;
        }

        return $headers;
    }

    protected function getEndCursor(array $pageInfo): ?string
    {
        return ($pageInfo['has_next_page'] ?? false) ? ($pageInfo['end_cursor'] ?? null) : null;
    }

    /**
     * Convert a post short code (the bit after /p/) to its numeric media id.
     * Done with decimal strings so it never overflows and needs no gmp/bcmath.
     */
    public static function shortCodeToMediaId(string $shortCode): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';
        $digits = [0]; // little-endian base-10 digits

        foreach (str_split($shortCode) as $char) {
            $value = strpos($alphabet, $char);
            if ($value === false) {
                throw new \InvalidArgumentException("Invalid short code: $shortCode");
            }
            $carry = $value;
            foreach ($digits as $i => $digit) {
                $product = $digit * 64 + $carry;
                $digits[$i] = $product % 10;
                $carry = intdiv($product, 10);
            }
            while ($carry > 0) {
                $digits[] = $carry % 10;
                $carry = intdiv($carry, 10);
            }
        }

        return ltrim(implode('', array_reverse($digits)), '0') ?: '0';
    }
}

<?php

namespace JWorksUK\InstagramApi\Endpoints;

use Exception;
use GuzzleHttp\Exception\GuzzleException;
use JWorksUK\InstagramApi\Models\Media;
use JWorksUK\InstagramApi\Responses\MediaResponse;
use Random\RandomException;

class GetMediaByUsernameEndpoint extends Endpoint
{
    /**
     * @throws Exception
     * @throws GuzzleException
     * @throws RandomException
     */
    public function execute(string $username, ?string $endCursor = null, int $limit = 12): MediaResponse
    {
        $response = $this->httpClient->request(
            'POST',
            self::API_BASE,
            [
                'form_params' => [
                    'doc_id' => '32201987959445177',
                    'variables' => json_encode([
                        'data' => [
                            'count' => $limit,
                            'include_reel_media_seen_timestamp' => true,
                            'include_relationship_info' => true,
                            'latest_besties_reel_media' => true,
                            'latest_reel_media' => true,
                        ],
                        'username' => $username,
                        '__relay_internal__pv__PolarisIsLoggedInrelayprovider' => true,
                        'after' => $endCursor
                    ]),
                ],
                'cookies' => $this->getCookies(),
                'headers' => $this->getDefaultHeaders(),
            ]
        );

        $response = json_decode($response->getBody(), true);

        if (!isset($response['data']['xdt_api__v1__feed__user_timeline_graphql_connection']['edges'])) {
            throw new Exception('media not found');
        }

        $media = collect($response['data']['xdt_api__v1__feed__user_timeline_graphql_connection']['edges'])
            ->pluck('node')
            ->map(function ($post) {
                return Media::create($post);
            });

        $endCursor = $this->getEndCursor(
            $response['data']['xdt_api__v1__feed__user_timeline_graphql_connection']['page_info']
        );

        return new MediaResponse($media, $endCursor);
    }

    protected function getEndCursor(array $pageInfo): ?string
    {
        if ($pageInfo['has_next_page']) {
            return $pageInfo['end_cursor'];
        }
        return null;
    }
}

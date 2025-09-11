<?php

namespace JWorksUK\InstagramApi\Endpoints;

use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Collection;
use JWorksUK\InstagramApi\Models\Story;
use Random\RandomException;

class GetStoriesEndpoint extends Endpoint
{
    /**
     * @param int[] $profileIds
     * @throws GuzzleException
     * @throws RandomException
     */
    public function execute(array $profileIds): Collection
    {
        $response = $this->httpClient->request(
            'POST',
            self::API_BASE,
            [
                'form_params' => [
                    'av' => 17841473472877267,
                    '__d' => 'www',
                    '__user' => 0,
                    '__a' => 1,
                    'dpr' => 2,
                    '__comet_req' => 7,
                    '__spin_b' => 'trunk',
                    '__spin_t' => 1757611380,
                    '__crn' => 'comet.igweb.PolarisProfilePostsTabRoute',
                    'fb_api_caller_class' => 'RelayModern',
                    'fb_api_req_friendly_name' => 'PolarisStoriesV3ReelPageStandaloneQuery',
                    'variables' => json_encode([
                        'reel_ids_arr' => $profileIds
                    ]),
                    'server_timestamps' => true,
                    'doc_id' => 24030498283300634,
                ],
                'cookies' => $this->getCookies(),
                'headers' => $this->getDefaultHeaders()
            ]
        );

        $response = json_decode((string) $response->getBody(), true);

        if (!isset($response['data']['xdt_api__v1__feed__reels_media']['reels_media'])) {
            return collect();
        }

        $reelsMedia = collect($response['data']['xdt_api__v1__feed__reels_media']['reels_media']);

        return collect($reelsMedia->reduce(function (array $stories, array $reelsMedia) {
            $user = $reelsMedia['user'];
             collect($reelsMedia['items'])->each(function (array $item) use (&$stories, $user) {
                 $story = Story::fromArray($item, $user['id']);
                 $stories[$story->getId()] = $story;
             });
            return $stories;
        }, []))->values();
    }
}

<?php

namespace JWorksUK\InstagramApi\Endpoints;

use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Collection;
use JWorksUK\InstagramApi\Exceptions\InstagramException;
use JWorksUK\InstagramApi\Models\Story;

class GetStoriesEndpoint extends Endpoint
{
    const string QUERY_NAME = 'PolarisStoriesV3ReelPageStandaloneQuery';
    const string DOC_ID = '29740604962242354';

    const array RELAY_PROVIDERS = [
        '__relay_internal__pv__PolarisCommunityNoteStoriesLabelEnabledrelayprovider' => true,
    ];

    /**
     * @param array<int|string> $profileIds
     * @return Collection<int, Story> empty when none of the profiles have an active story
     * @throws InstagramException|GuzzleException
     */
    public function execute(array $profileIds): Collection
    {
        $data = $this->graphql(self::QUERY_NAME, self::DOC_ID, [
            'reel_ids_arr' => array_map('strval', array_values($profileIds)),
        ]);

        if (!array_key_exists('xdt_api__v1__feed__reels_media', $data)) {
            throw new InstagramException('stories not found');
        }

        $stories = [];
        foreach ($data['xdt_api__v1__feed__reels_media']['reels_media'] ?? [] as $reel) {
            foreach ($reel['items'] ?? [] as $item) {
                $story = Story::fromArray($item, $reel['user']['id'] ?? $reel['user']['pk'] ?? null);
                $stories[$story->getId()] = $story;
            }
        }

        return collect($stories)->values();
    }
}

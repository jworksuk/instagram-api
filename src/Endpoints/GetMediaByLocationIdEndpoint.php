<?php

namespace JWorksUK\InstagramApi\Endpoints;

use GuzzleHttp\Exception\GuzzleException;
use JWorksUK\InstagramApi\Exceptions\InstagramException;
use JWorksUK\InstagramApi\Models\Media;
use JWorksUK\InstagramApi\Responses\MediaResponse;

class GetMediaByLocationIdEndpoint extends Endpoint
{
    const string QUERY_NAME = 'PolarisLocationPageTabContentQuery_connection';
    const string DOC_ID = '29432877056335465';

    const array RELAY_PROVIDERS = [
        '__relay_internal__pv__PolarisShortDramaEnabledrelayprovider' => true,
        '__relay_internal__pv__PolarisSEOIsCrawlerrelayprovider' => false,
    ];

    /**
     * @param string $tab 'ranked' (top posts, what instagram.com shows) or 'recent'
     * @throws InstagramException|GuzzleException
     */
    public function execute(
        int|string $locationId,
        ?string $endCursor = null,
        int $limit = 12,
        string $tab = 'recent'
    ): MediaResponse {
        $data = $this->graphql(self::QUERY_NAME, self::DOC_ID, [
            'after' => $endCursor,
            'first' => $limit,
            'location_id' => (string) $locationId,
            'page_size_override' => $limit,
            'tab' => $tab,
        ]);

        $connection = $data['xdt_location_get_web_info_tab'] ?? null;

        if (!isset($connection['edges'])) {
            throw new InstagramException('media not found');
        }

        $media = collect($connection['edges'])
            ->pluck('node')
            ->map(fn (array $post) => Media::create($post));

        return new MediaResponse($media, $this->getEndCursor($connection['page_info'] ?? []));
    }
}

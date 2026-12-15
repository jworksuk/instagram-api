<?php

namespace JWorksUK\InstagramApi\Endpoints;

use GuzzleHttp\Exception\GuzzleException;
use JWorksUK\InstagramApi\Exceptions\InstagramException;
use JWorksUK\InstagramApi\Models\Media;
use JWorksUK\InstagramApi\Responses\MediaResponse;

class GetMediaByUsernameEndpoint extends Endpoint
{
    const string QUERY_NAME = 'PolarisProfilePostsTabContentQuery_connection';
    const string DOC_ID = '29701968462775981';

    const array RELAY_PROVIDERS = [
        '__relay_internal__pv__PolarisProductTagIndicatorEnabledrelayprovider' => false,
        '__relay_internal__pv__PolarisLinksInMediaEnabledrelayprovider' => false,
        '__relay_internal__pv__PolarisMultiCaptionCarouselEnabledrelayprovider' => true,
        '__relay_internal__pv__PolarisShortDramaEnabledrelayprovider' => true,
        '__relay_internal__pv__PolarisSEOIsCrawlerrelayprovider' => false,
        '__relay_internal__pv__PolarisThreadsStyleCommentsEnabledrelayprovider' => false,
        '__relay_internal__pv__PolarisReelsRecoDebugOverlayEnabledrelayprovider' => false,
    ];

    /**
     * @throws InstagramException|GuzzleException
     */
    public function execute(string $username, ?string $endCursor = null, int $limit = 12): MediaResponse
    {
        $data = $this->graphql(self::QUERY_NAME, self::DOC_ID, [
            'after' => $endCursor,
            'before' => null,
            'data' => [
                'count' => $limit,
                'include_reel_media_seen_timestamp' => true,
                'include_relationship_info' => true,
                'latest_besties_reel_media' => true,
                'latest_reel_media' => true,
            ],
            'first' => $limit,
            'include_multi_captions' => true,
            'last' => null,
            'pass_links_in_media_enabled' => false,
            'pass_product_tag_indicator_enabled' => false,
            'username' => $username,
        ]);

        $connection = $data['xdt_api__v1__feed__user_timeline_graphql_connection'] ?? null;

        if (!isset($connection['edges'])) {
            throw new InstagramException('media not found');
        }

        $media = collect($connection['edges'])
            ->pluck('node')
            ->map(fn (array $post) => Media::create($post));

        return new MediaResponse($media, $this->getEndCursor($connection['page_info'] ?? []));
    }
}

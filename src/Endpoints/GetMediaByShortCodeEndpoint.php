<?php

namespace JWorksUK\InstagramApi\Endpoints;

use GuzzleHttp\Exception\GuzzleException;
use JWorksUK\InstagramApi\Exceptions\InstagramException;
use JWorksUK\InstagramApi\Models\Media;

class GetMediaByShortCodeEndpoint extends Endpoint
{
    const string QUERY_NAME = 'PolarisPostActionLoadPostQueryShortcodeQuery';
    const string DOC_ID = '30469030499366397';

    const array RELAY_PROVIDERS = [
        '__relay_internal__pv__PolarisLinksInMediaEnabledrelayprovider' => false,
    ];

    /**
     * @throws InstagramException|GuzzleException
     */
    public function execute(string $shortCode): Media
    {
        $data = $this->graphql(self::QUERY_NAME, self::DOC_ID, ['shortcode' => $shortCode]);

        $item = $data['xdt_api__v1__media__shortcode__web_info']['items'][0] ?? null;

        if ($item === null) {
            throw new InstagramException('media not found');
        }

        return Media::create($item);
    }
}

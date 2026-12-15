<?php

namespace JWorksUK\InstagramApi\Endpoints;

use GuzzleHttp\Exception\GuzzleException;
use JWorksUK\InstagramApi\Exceptions\InstagramException;
use JWorksUK\InstagramApi\Models\Profile;

class GetProfileByIdEndpoint extends Endpoint
{
    const string QUERY_NAME = 'PolarisProfilePageContentQuery';
    const string DOC_ID = '29442174885450179';

    const array RELAY_PROVIDERS = [
        '__relay_internal__pv__PolarisCannesGuardianExperienceEnabledrelayprovider' => true,
        '__relay_internal__pv__PolarisCASB976ProfileEnabledrelayprovider' => false,
        '__relay_internal__pv__PolarisProfileInformTreatmentBannerEnabledrelayprovider' => false,
        '__relay_internal__pv__PolarisWebSchoolsEnabledrelayprovider' => false,
        '__relay_internal__pv__PolarisProfileRingsGradientEnabledrelayprovider' => true,
        '__relay_internal__pv__PolarisLegalReportEnabledrelayprovider' => false,
        '__relay_internal__pv__PolarisRepostsConsumptionEnabledrelayprovider' => true,
        '__relay_internal__pv__PolarisShortDramaEnabledrelayprovider' => true,
    ];

    /**
     * @throws InstagramException|GuzzleException
     */
    public function execute(int|string $instagramId): Profile
    {
        $data = $this->graphql(self::QUERY_NAME, self::DOC_ID, [
            'id' => (string) $instagramId,
            'enable_integrity_filters' => true,
        ]);

        if (!isset($data['user']['username'])) {
            throw new InstagramException('profile not found');
        }

        return Profile::fromArray($data['user']);
    }
}

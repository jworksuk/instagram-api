<?php

namespace JWorksUK\InstagramApi;

use JWorksUK\InstagramApi\Exceptions\InstagramException;

/**
 * Per-page tokens that instagram.com's web app sends with every GraphQL request.
 * They are embedded in the HTML of any logged-in page and stay valid for the session.
 */
final class WebSession
{
    public function __construct(
        public readonly string $lsd,
        public readonly string $fbDtsg,
        public readonly string $actorId,
        public readonly ?string $revision = null,
        public readonly ?string $spinTime = null,
        public readonly ?string $hsi = null,
    ) {
    }

    /**
     * @throws InstagramException when the page is a logged-out page
     */
    public static function fromHtml(string $html, ?string $fallbackActorId = null): self
    {
        $find = static fn (string $pattern) => preg_match($pattern, $html, $m) ? $m[1] : null;

        $lsd = $find('/"LSD",\[\],\{"token":"([^"]+)"/');
        $fbDtsg = $find('/"DTSGInitialData",\[\],\{"token":"([^"]+)"/');

        // `av` is the account's 17-digit Meta id (1784...), not the ds_user_id cookie.
        $actorId = $find('/"CurrentUserInitialData",\[\],\{[^}]*?"ACCOUNT_ID":"(\d+)"/')
            ?? $find('/"actorID":"(\d+)"/')
            ?? $find('/"viewer_id":"(1784\d+)"/')
            ?? $fallbackActorId;

        if ($lsd === null || $fbDtsg === null || $actorId === null) {
            throw new InstagramException(
                'Could not read session tokens from instagram.com (missing: '
                . implode(', ', array_keys(array_filter(
                    ['lsd' => $lsd, 'fb_dtsg' => $fbDtsg, 'av' => $actorId],
                    fn ($v) => $v === null
                )))
                . '). Are the session cookies still valid?'
            );
        }

        return new self(
            $lsd,
            $fbDtsg,
            $actorId,
            $find('/"server_revision":(\d+)/') ?? $find('/"__spin_r":(\d+)/'),
            $find('/"__spin_t":(\d+)/'),
            $find('/"hsi":"(\d+)"/'),
        );
    }

    /**
     * The form fields instagram.com adds to every /api/graphql request.
     */
    public function formFields(): array
    {
        return array_filter([
            'av' => $this->actorId,
            '__d' => 'www',
            '__user' => '0',
            '__a' => '1',
            'dpr' => '2',
            '__ccg' => 'EXCELLENT',
            '__rev' => $this->revision,
            '__hsi' => $this->hsi,
            '__comet_req' => '7',
            'fb_dtsg' => $this->fbDtsg,
            'jazoest' => $this->jazoest(),
            'lsd' => $this->lsd,
            '__spin_r' => $this->revision,
            '__spin_b' => 'trunk',
            '__spin_t' => $this->spinTime,
        ], fn ($v) => $v !== null);
    }

    /**
     * Checksum of fb_dtsg: "2" followed by the sum of its character codes.
     */
    public function jazoest(): string
    {
        return '2' . array_sum(array_map('ord', str_split($this->fbDtsg)));
    }
}

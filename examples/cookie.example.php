<?php

/*
 * Copy to cookie.php (gitignored) and fill in from a logged-in instagram.com session:
 * Chrome DevTools > Application > Cookies > https://www.instagram.com.
 *
 * Instagram treats a request carrying only `sessionid` as logged out, so copy all of these.
 */

$cookies = [
    'sessionid'  => '',
    'ds_user_id' => '',
    'csrftoken'  => '',
    'mid'        => '',
    'ig_did'     => '',
    'datr'       => '',
];

return GuzzleHttp\Cookie\CookieJar::fromArray(array_filter($cookies), '.instagram.com');

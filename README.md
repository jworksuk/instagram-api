# instagram-api

[![Latest Version on Packagist][ico-version]][link-packagist]
[![Software License][ico-license]](LICENSE.md)
[![Tests][ico-tests]][link-tests]
[![Linter][ico-lint]][link-lint]
[![Coverage Status][ico-scrutinizer]][link-scrutinizer]
[![Quality Score][ico-code-quality]][link-code-quality]
[![Total Downloads][ico-downloads]][link-downloads]

## Structure

If any of the following are applicable to your project, then the directory structure should follow industry best practices by being named the following.

```
bin/        
build/
docs/
config/
src/
tests/
vendor/
```


## Install

Via Composer

``` bash
$ composer require jworksuk/instagram-api
```

## Usage

This talks to instagram.com's private web API, so it needs the cookies of a logged-in session.
Instagram treats a request that carries only `sessionid` as logged out: copy `sessionid`,
`ds_user_id`, `csrftoken`, `mid`, `ig_did` and `datr` from your browser
(see `examples/cookie.example.php`).

``` php
$cookieJar = GuzzleHttp\Cookie\CookieJar::fromArray([
    'sessionid'  => '...',
    'ds_user_id' => '...',
    'csrftoken'  => '...',
    // ...
], '.instagram.com');

$instagram = new JWorksUK\InstagramApi\Client(new GuzzleHttp\Client(), $cookieJar);

$profile  = $instagram->getProfile('instagram');
$media    = $instagram->getMedia('instagram', limit: 12);
$post     = $instagram->getMediaByShortCode('DF5POlOxZkQ');
$comments = $instagram->getCommentsByShortCode('DF5POlOxZkQ');
$stories  = $instagram->getStoriesByProfileIds([25025320]);
$nearby   = $instagram->getMediaByLocationId(106078429431815, tab: 'ranked');
```

Failures throw `JWorksUK\InstagramApi\Exceptions\InstagramException`.

### When it stops working

Instagram's web app uses persisted GraphQL queries identified by a `doc_id`, and those IDs
change every few months. Each endpoint class in `src/Endpoints` keeps its `QUERY_NAME` and
`DOC_ID` as constants. When a query starts failing with "execution error", open the matching
page on instagram.com with DevTools' Network tab, filter on `api/graphql`, find the request
whose `fb_api_req_friendly_name` matches `QUERY_NAME`, and copy its `doc_id`.

## Change log

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Testing

``` bash
$ composer test
```

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) and [CODE_OF_CONDUCT](CODE_OF_CONDUCT.md) for details.

## Security

If you discover any security related issues, please email me@jworksuk.com instead of using the issue tracker.

## Credits

- [Jesse James][link-author]
- [All Contributors][link-contributors]

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.

[ico-version]: https://img.shields.io/packagist/v/jworksuk/instagram-api.svg?style=flat-square
[ico-license]: https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square
[ico-tests]: https://github.com/jworksuk/instagram-api/actions/workflows/tests.yml/badge.svg
[ico-lint]: https://github.com/jworksuk/instagram-api/actions/workflows/lint.yml/badge.svg
[ico-scrutinizer]: https://img.shields.io/scrutinizer/coverage/g/jworksuk/instagram-api.svg?style=flat-square
[ico-code-quality]: https://img.shields.io/scrutinizer/g/jworksuk/instagram-api.svg?style=flat-square
[ico-downloads]: https://img.shields.io/packagist/dt/jworksuk/instagram-api.svg?style=flat-square

[link-packagist]: https://packagist.org/packages/jworksuk/instagram-api
[link-tests]: https://github.com/jworksuk/instagram-api/actions/workflows/tests.yml
[link-lint]: https://github.com/jworksuk/instagram-api/actions/workflows/lint.yml
[link-scrutinizer]: https://scrutinizer-ci.com/g/jworksuk/instagram-api/code-structure
[link-code-quality]: https://scrutinizer-ci.com/g/jworksuk/instagram-api
[link-downloads]: https://packagist.org/packages/jworksuk/instagram-api
[link-author]: https://github.com/jworksuk
[link-contributors]: ../../contributors

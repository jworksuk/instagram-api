# Changelog

All notable changes to `instagram-api` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## 2.0.0 - 2026-12-15

Instagram changed its web API, and every 1.x method had stopped working. 2.0 rebuilds them on the
requests instagram.com makes today.

### Upgrading from 1.x (breaking changes)
- **Cookies:** a jar holding only `sessionid` is now treated as logged out. Also send `ds_user_id`, and
  ideally `ig_did` and `datr`, from the same browser session (see `examples/cookie.example.php`).
- `getStoriesByProfileIds()` throws `InstagramException` when Instagram rejects the request, instead of
  returning an empty collection. An empty collection now always means "no active stories".
- Errors throw `JWorksUK\InstagramApi\Exceptions\InstagramException`, which extends `Exception`.
- `Client::API_BASE` was removed. Each endpoint class has its own `QUERY_NAME` and `DOC_ID`.
- `getCommentsByShortCode()` ignores `$limit`, because Instagram picks the page size. The end cursor
  is now Instagram's `next_min_id`.
- `Endpoint` constructors take an optional third argument (`WebSession|Closure|null`).

### Added
- `Client::getMediaByShortCode()`.
- `WebSession`: the page tokens (`lsd`, `fb_dtsg`, `av`, revision) instagram.com sends with every GraphQL
  request, read once per `Client` from the homepage. See `Client::getWebSession()`.
- `InstagramException`, thrown for HTML (logged-out) responses, GraphQL errors and `require_login` responses.
- Endpoint classes for every `Client` method, each with its `QUERY_NAME` / `DOC_ID` as constants.

### Changed
- All GraphQL queries now go to `/api/graphql` with the `doc_id`s instagram.com used in Dec 2026.
- `getProfile()` reads the profile id from the profile page and then loads the profile by id
  (`web_profile_info` was removed by Instagram).
- `getCommentsByShortCode()` uses the REST endpoint `/api/v1/media/{id}/comments/`; the end cursor is
  Instagram's `next_min_id` and `$limit` is ignored.
- `getStoriesByProfileIds()` throws on error responses instead of returning an empty collection, and no
  longer sends a hard-coded account id.
- The `x-csrftoken` header is taken from the `csrftoken` cookie instead of being random.

### Deprecated
- `getMediaDetail()`: use `getMediaByShortCode()`.

### Fixed
- `Media` no longer crashes when every image candidate is wider than 640px.

### Security
- Dependencies updated (Guzzle 7.18, Carbon 3.15, PHPUnit 12.5, PHP_CodeSniffer 3.13); `composer audit` is clean.

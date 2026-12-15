<?php

namespace JWorksUK\InstagramApi\Endpoints;

use GuzzleHttp\Exception\GuzzleException;
use JWorksUK\InstagramApi\Exceptions\InstagramException;
use JWorksUK\InstagramApi\Models\Comment;
use JWorksUK\InstagramApi\Responses\CommentsResponse;

/**
 * Comments now come from the REST endpoint /api/v1/media/{media_id}/comments/.
 * The page size is chosen by Instagram; pass the returned end cursor to get the next page.
 */
class GetCommentsByShortCodeEndpoint extends Endpoint
{
    /**
     * @throws InstagramException|GuzzleException
     */
    public function execute(string $shortCode, ?string $endCursor = null): CommentsResponse
    {
        $query = [
            'can_support_threading' => 'true',
            'permalink_enabled' => 'false',
        ];
        if ($endCursor !== null) {
            $query['min_id'] = $endCursor;
        }

        $json = $this->rest('media/' . self::shortCodeToMediaId($shortCode) . '/comments/', $query);

        if (!isset($json['comments'])) {
            throw new InstagramException('comments not found');
        }

        $comments = collect($json['comments'])->map(fn (array $comment) => Comment::create($comment));
        // The web app loads comments top-down: further pages are flagged by has_more_headload_comments
        // (has_more_comments stays false) and fetched by passing next_min_id back as min_id.
        $hasMore = ($json['has_more_headload_comments'] ?? false) || ($json['has_more_comments'] ?? false);
        $next = $hasMore ? ($json['next_min_id'] ?? null) : null;

        return new CommentsResponse($comments, $next);
    }
}

<?php

namespace JWorksUK\InstagramApi\Models;

use DateTime;
use Illuminate\Contracts\Support\Arrayable;

class Story implements Arrayable
{
    public function __construct(
        protected int      $id,
        protected ?int     $userId,
        protected DateTime $takenAtDate,
        protected ?string  $videoUrl,
        protected string   $displayUrl,
        protected string   $typeName,
        protected array    $mentions = [],
        protected ?int     $locationId = null
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function getTakenAtDate(): DateTime
    {
        return $this->takenAtDate;
    }

    public function getVideoUrl(): ?string
    {
        return $this->videoUrl;
    }

    public function getDisplayUrl(): string
    {
        return $this->displayUrl;
    }

    public function getTypeName(): string
    {
        return $this->typeName;
    }

    /**
     * @return string[]
     */
    public function getMentions(): array
    {
        return $this->mentions;
    }

    public function getLocationId(): ?int
    {
        return $this->locationId;
    }

    protected static function getVideoUrlFromArray(?array $data): ?string
    {
        if (empty($data)) {
            return null;
        }

        return $data[0]['url'] ?? null;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'taken_at_date' => $this->takenAtDate,
            'video_url' => $this->videoUrl,
            'display_url' => $this->displayUrl,
            'type_name' => $this->typeName,
            'mentions' => $this->mentions,
            'location_id' => $this->locationId
        ];
    }

    public static function fromArray(array $story, ?int $userId): self
    {
        // get taggable objects
        $tappableObjects = collect($story['tappable_objects'] ?? []);

        // get location id from taggable objects
        $locationId = $tappableObjects->filter(function ($taggableObject) {
            return $taggableObject['__typename'] === 'GraphTappableLocation';
        })->map(function ($location) {
            return $location['id'];
        })->first() ?? null;

        // get mentions from taggable objects
        $mentions = $tappableObjects->filter(function ($taggableObject) {
            return $taggableObject['__typename'] === 'GraphTappableMention';
        })->map(function ($mention) {
            return $mention['username'];
        })->toArray();

        return new Story(
            $story['pk'],
            $userId,
            DateTime::createFromFormat('U', $story['taken_at']),
            static::getVideoUrlFromArray($story['video_versions'] ?? []),
            $story['image_versions2']['candidates'][0]['url'],
            $story['__typename'],
            $mentions,
            $locationId,
        );
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Media\Media;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * One card of a media carousel: an image or video by public URL, optional text, and either
 * one URL button or one or more quick-reply buttons.
 */
final class CarouselCard
{
    public const MAX_BODY_LENGTH = 160;

    public const MAX_LINE_BREAKS = 2;

    private ?string $body = null;

    /** @var array{display_text: string, url: string}|null */
    private ?array $urlButton = null;

    /** @var list<array{id: string, title: string}> */
    private array $quickReplies = [];

    private function __construct(
        private readonly string $headerType,
        private readonly Media $media,
    ) {
        if (! $media->isUrl()) {
            throw InvalidMessage::invalid('carousel card header', 'needs a public media URL, not a media ID');
        }
    }

    public static function image(Media|string $image): self
    {
        return new self('image', Media::from($image));
    }

    public static function video(Media|string $video): self
    {
        return new self('video', Media::from($video));
    }

    public function body(string $body): self
    {
        Assert::text($body, self::MAX_BODY_LENGTH, 'card body text');

        if (substr_count($body, "\n") > self::MAX_LINE_BREAKS) {
            throw InvalidMessage::invalid('card body text', 'can have at most '.self::MAX_LINE_BREAKS.' line breaks');
        }

        $card = clone $this;
        $card->body = $body;

        return $card;
    }

    public function urlButton(string $label, string $url): self
    {
        if ($this->quickReplies !== []) {
            throw InvalidMessage::invalid('carousel card', 'can have a URL button or quick-reply buttons, not both');
        }

        $card = clone $this;
        $card->urlButton = ['display_text' => Assert::text($label, 20, 'URL button label'), 'url' => Assert::url($url, 'URL button URL')];

        return $card;
    }

    public function quickReply(string $id, string $title): self
    {
        if ($this->urlButton !== null) {
            throw InvalidMessage::invalid('carousel card', 'can have a URL button or quick-reply buttons, not both');
        }

        $quickReplies = [...$this->quickReplies, [
            'id' => Assert::text($id, 256, 'quick-reply button ID'),
            'title' => Assert::text($title, 20, 'quick-reply button title'),
        ]];

        Assert::unique(array_column($quickReplies, 'id'), 'quick-reply button ID');

        $card = clone $this;
        $card->quickReplies = $quickReplies;

        return $card;
    }

    /**
     * Cards in one carousel must share their buttons' type and number: `url`, or `quick_reply:2`.
     */
    public function buttonLayout(): string
    {
        return match (true) {
            $this->urlButton !== null => 'url',
            $this->quickReplies !== [] => 'quick_reply:'.count($this->quickReplies),
            default => throw InvalidMessage::invalid('carousel card', 'needs a URL button or quick-reply buttons'),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(int $index): array
    {
        $card = [
            'card_index' => $index,
            'type' => 'cta_url',
            'header' => ['type' => $this->headerType, $this->headerType => $this->media->toArray()],
        ];

        if ($this->body !== null) {
            $card['body'] = ['text' => $this->body];
        }

        $card['action'] = $this->urlButton !== null
            ? ['name' => 'cta_url', 'parameters' => $this->urlButton]
            : ['buttons' => array_map(static fn (array $reply): array => ['type' => 'quick_reply', 'quick_reply' => $reply], $this->quickReplies)];

        return $card;
    }
}

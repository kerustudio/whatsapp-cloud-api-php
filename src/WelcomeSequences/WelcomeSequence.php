<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\WelcomeSequences;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * The welcome a user gets on opening a chat from a Click to WhatsApp ad: a text, a message
 * prefilled in their composer, and quick replies, which Meta calls ice breakers. Each part is
 * optional, but a sequence has at least one.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/ctwa/welcome-message-sequences
 */
final readonly class WelcomeSequence
{
    /**
     * @param  list<string>  $quickReplies
     */
    private function __construct(
        public ?string $text = null,
        public ?string $prefilledMessage = null,
        public array $quickReplies = [],
    ) {}

    public static function make(): self
    {
        return new self;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $quickReplies = array_map(static fn (array $reply): ?string => Data::string($reply, 'title'), Data::objects($data, 'ice_breakers'));

        return new self(
            Data::string($data, 'text'),
            Data::string(Data::object($data, 'autofill_message'), 'content'),
            array_values(array_filter($quickReplies, is_string(...))),
        );
    }

    public function text(string $text): self
    {
        return new self(Guard::filled($text, 'welcome text'), $this->prefilledMessage, $this->quickReplies);
    }

    public function prefilledMessage(string $message): self
    {
        return new self($this->text, Guard::filled($message, 'prefilled message'), $this->quickReplies);
    }

    public function quickReplies(string $title, string ...$more): self
    {
        $titles = array_map(static fn (string $title): string => Guard::filled($title, 'quick reply'), [$title, ...$more]);

        return new self($this->text, $this->prefilledMessage, array_values($titles));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $sequence = [];

        if ($this->text !== null) {
            $sequence['text'] = $this->text;
        }

        if ($this->prefilledMessage !== null) {
            $sequence['autofill_message'] = ['content' => $this->prefilledMessage];
        }

        if ($this->quickReplies !== []) {
            $sequence['ice_breakers'] = array_map(static fn (string $title): array => ['title' => $title], $this->quickReplies);
        }

        if ($sequence === []) {
            throw InvalidRequest::empty('welcome message sequence');
        }

        return $sequence;
    }
}

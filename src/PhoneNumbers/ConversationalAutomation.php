<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\PhoneNumbers;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * A phone number's conversational components: up to 4 ice breakers shown in a new chat, up
 * to 30 slash commands, and whether new chats send you a `request_welcome` message.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/business-phone-numbers/conversational-components
 */
final readonly class ConversationalAutomation
{
    public const MAX_PROMPTS = 4;

    public const MAX_PROMPT_LENGTH = 80;

    public const MAX_COMMANDS = 30;

    /**
     * @param  list<string>|null  $prompts
     * @param  list<Command>|null  $commands
     */
    private function __construct(
        public ?array $prompts = null,
        public ?array $commands = null,
        public ?bool $welcomeMessage = null,
    ) {}

    public static function make(): self
    {
        return new self;
    }

    /**
     * Reads the `conversational_automation` object Meta returns.
     *
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $prompts = $data['prompts'] ?? [];

        return new self(
            is_array($prompts) ? array_values(array_filter($prompts, is_string(...))) : [],
            array_values(array_filter(array_map(Command::from(...), Data::objects($data, 'commands')))),
            Data::bool($data, 'enable_welcome_message'),
        );
    }

    /**
     * Replaces the ice breakers, up to 4 of up to 80 characters. None removes them.
     */
    public function prompts(string ...$prompts): self
    {
        Guard::count($prompts, 0, self::MAX_PROMPTS, 'ice breakers');

        foreach ($prompts as $prompt) {
            Guard::text($prompt, self::MAX_PROMPT_LENGTH, 'ice breaker');
        }

        return new self(array_values($prompts), $this->commands, $this->welcomeMessage);
    }

    /**
     * Replaces the commands, up to 30 with unique names. None removes them.
     */
    public function commands(Command ...$commands): self
    {
        Guard::count($commands, 0, self::MAX_COMMANDS, 'commands');

        $names = array_map(static fn (Command $command): string => $command->name, $commands);

        if (count(array_unique($names)) !== count($names)) {
            throw InvalidRequest::invalid('commands', 'must have unique names');
        }

        return new self($this->prompts, array_values($commands), $this->welcomeMessage);
    }

    /**
     * Whether a user opening a chat for the first time sends you a `request_welcome` message
     * to answer with a welcome.
     */
    public function welcomeMessage(bool $enabled = true): self
    {
        return new self($this->prompts, $this->commands, $enabled);
    }

    public function isEmpty(): bool
    {
        return $this->prompts === null && $this->commands === null && $this->welcomeMessage === null;
    }

    /**
     * Only what was set, so the rest of the configuration stays as it is.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        if ($this->isEmpty()) {
            throw InvalidRequest::invalid('conversational automation', 'changes nothing');
        }

        $body = [];

        if ($this->welcomeMessage !== null) {
            $body['enable_welcome_message'] = $this->welcomeMessage;
        }

        if ($this->commands !== null) {
            $body['commands'] = array_map(static fn (Command $command): array => $command->toArray(), $this->commands);
        }

        if ($this->prompts !== null) {
            $body['prompts'] = $this->prompts;
        }

        return $body;
    }
}

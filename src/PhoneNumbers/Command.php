<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\PhoneNumbers;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * A command users see when they type `/` in a chat with the business, with a hint, such as
 * `/imagine - Create images using a text prompt`. Using one sends its text as a message.
 */
final readonly class Command
{
    public const MAX_NAME_LENGTH = 32;

    public const MAX_DESCRIPTION_LENGTH = 256;

    private function __construct(
        public string $name,
        public string $description,
    ) {}

    /**
     * @param  string  $name  without the slash, such as `imagine`
     */
    public static function make(string $name, string $description): self
    {
        Guard::text($name, self::MAX_NAME_LENGTH, 'command name');

        if (str_starts_with($name, '/') || preg_match('/\s/', $name) === 1) {
            throw InvalidRequest::invalid("command name [{$name}]", 'must be one word without the leading slash');
        }

        return new self($name, Guard::text($description, self::MAX_DESCRIPTION_LENGTH, 'command description'));
    }

    /**
     * Reads a command Meta returns, without the checks applied to new ones.
     *
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $name = Data::string($data, 'command_name');

        return $name === null ? null : new self($name, Data::string($data, 'command_description') ?? '');
    }

    /**
     * @return array{command_name: string, command_description: string}
     */
    public function toArray(): array
    {
        return ['command_name' => $this->name, 'command_description' => $this->description];
    }
}

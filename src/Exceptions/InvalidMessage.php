<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

use InvalidArgumentException;
use KeruStudio\WhatsAppCloudApi\Messages\Message;

final class InvalidMessage extends InvalidArgumentException implements WhatsAppException
{
    public static function withoutRecipient(Message $message): self
    {
        return new self(sprintf('The %s message has no recipient. Create it with %s::to().', $message->describe(), $message::class));
    }

    public static function groupsOnly(Message $message): self
    {
        return new self(sprintf('The %s message can only be sent to a group.', $message->describe()));
    }

    public static function missing(string $field, Message $message): self
    {
        return new self(sprintf('The %s message needs a %s.', $message->describe(), $field));
    }

    public static function tooLong(string $field, int $limit): self
    {
        return new self("The {$field} can be at most {$limit} characters.");
    }

    public static function count(string $items, int $min, int $max): self
    {
        return new self($min === $max ? "There must be exactly {$min} {$items}." : "There must be between {$min} and {$max} {$items}.");
    }

    public static function outOfRange(string $field, int $value, int $min, int $max): self
    {
        return new self("The {$field} must be between {$min} and {$max}, not {$value}.");
    }

    public static function duplicate(string $field, string $value): self
    {
        return new self("Each {$field} must be unique, and [{$value}] is used more than once.");
    }

    public static function invalid(string $field, string $reason): self
    {
        return new self("The {$field} {$reason}.");
    }
}

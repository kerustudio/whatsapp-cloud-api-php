<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

use InvalidArgumentException;
use KeruStudio\WhatsAppCloudApi\Messages\Message;

final class InvalidMessage extends InvalidArgumentException implements WhatsAppException
{
    public static function withoutRecipient(Message $message): self
    {
        return new self(sprintf('The %s message has no recipient. Create it with %s::to().', $message->type(), $message::class));
    }

    public static function missing(string $field, Message $message): self
    {
        return new self(sprintf('The %s message needs a %s.', $message->type(), $field));
    }

    public static function tooLong(string $field, int $limit): self
    {
        return new self("The {$field} can be at most {$limit} characters.");
    }

    public static function invalid(string $field, string $reason): self
    {
        return new self("The {$field} {$reason}.");
    }
}

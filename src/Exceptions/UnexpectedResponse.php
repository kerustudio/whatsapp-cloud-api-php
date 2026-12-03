<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

use RuntimeException;
use Throwable;

/**
 * The Graph API answered with something this package can't read: not a JSON object, a
 * failure status without an error object, or a success that lacks a field it must have.
 */
final class UnexpectedResponse extends RuntimeException implements WhatsAppException
{
    private function __construct(
        string $message,
        public readonly int $status,
        public readonly string $body,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function unreadable(int $status, string $body, ?Throwable $previous = null): self
    {
        return new self("The Graph API returned an unexpected response (HTTP {$status}).", $status, $body, $previous);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function missing(string $field, array $data): self
    {
        $body = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);

        return new self("The Graph API response has no {$field}.", 200, $body === false ? '' : $body);
    }
}

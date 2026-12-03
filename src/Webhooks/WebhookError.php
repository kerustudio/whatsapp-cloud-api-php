<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Exceptions\OutsideCustomerServiceWindow;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * An error reported in a webhook: for a failed message, an unsupported incoming message,
 * or a problem with the app or account.
 */
final readonly class WebhookError
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public int $code,
        public ?string $title,
        public ?string $message,
        public ?string $details,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::int($data, 'code') ?? 0,
            Data::string($data, 'title'),
            Data::string($data, 'message'),
            Data::string(Data::object($data, 'error_data'), 'details'),
            $data,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<self>
     */
    public static function listFrom(array $data): array
    {
        return array_map(self::from(...), Data::objects($data, 'errors'));
    }

    /**
     * The exception the API would throw for this error, such as
     * {@see OutsideCustomerServiceWindow}.
     */
    public function toException(): GraphException
    {
        return GraphException::from([
            'message' => $this->message ?? $this->title ?? 'Unknown error',
            'code' => $this->code,
            'error_data' => ['details' => $this->details],
        ], 200);
    }
}

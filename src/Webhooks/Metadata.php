<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The business phone number a webhook is for.
 */
final readonly class Metadata
{
    public function __construct(
        public ?string $displayPhoneNumber,
        public ?string $phoneNumberId,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(Data::string($data, 'display_phone_number'), Data::string($data, 'phone_number_id'));
    }
}

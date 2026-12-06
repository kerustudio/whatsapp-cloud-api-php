<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The public key flow endpoint requests are encrypted with, as stored for the phone number,
 * and whether Meta's signature of it is still valid.
 */
final readonly class BusinessPublicKey
{
    public const VALID = 'VALID';

    public const MISMATCH = 'MISMATCH';

    public function __construct(
        public ?string $key,
        public ?string $signatureStatus,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::string($data, 'business_public_key'),
            Data::string($data, 'business_public_key_signature_status'),
        );
    }

    public function isValid(): bool
    {
        return $this->key !== null && $this->signatureStatus === self::VALID;
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * Whether a phone number's message requests, responses and echo webhooks are encrypted as JWE,
 * on top of TLS. When they are, Meta gives the fingerprint of the business's public key and
 * Cloud API's own public key.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/messages/payload-encryption
 */
final readonly class PayloadEncryption
{
    public function __construct(
        public bool $enabled,
        public ?string $clientKeyFingerprint = null,
        public ?string $cloudEncryptionKey = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::string($data, 'status') === 'enabled',
            Data::string($data, 'client_encryption_key_fingerprint'),
            Data::string($data, 'cloud_encryption_key'),
        );
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates\Definition;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;

/**
 * The Android app a one-tap or zero-tap code is filled into.
 */
final readonly class SupportedApp
{
    public const MAX_PACKAGE_NAME_LENGTH = 224;

    public const SIGNATURE_HASH_LENGTH = 11;

    private function __construct(
        public string $packageName,
        public string $signatureHash,
    ) {}

    /**
     * @param  string  $packageName  such as com.example.luckyshrub: two or more dot-separated
     *                               segments that each start with a letter
     * @param  string  $signatureHash  the 11-character app signing key hash
     */
    public static function android(string $packageName, string $signatureHash): self
    {
        if (strlen($packageName) > self::MAX_PACKAGE_NAME_LENGTH || preg_match('/^[a-zA-Z]\w*(\.[a-zA-Z]\w*)+$/', $packageName) !== 1) {
            throw InvalidRequest::invalid("package name [{$packageName}]", 'must be at most 224 letters, digits and underscores in two or more dot-separated segments that start with a letter');
        }

        if (preg_match('/^[a-zA-Z0-9+\/=]{'.self::SIGNATURE_HASH_LENGTH.'}$/', $signatureHash) !== 1) {
            throw InvalidRequest::invalid("signature hash [{$signatureHash}]", 'must be exactly 11 letters, digits, +, / or =');
        }

        return new self($packageName, $signatureHash);
    }

    /**
     * @return array{package_name: string, signature_hash: string}
     */
    public function toArray(): array
    {
        return ['package_name' => $this->packageName, 'signature_hash' => $this->signatureHash];
    }
}

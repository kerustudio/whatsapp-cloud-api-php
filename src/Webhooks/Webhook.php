<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use JsonException;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidWebhook;
use SensitiveParameter;

/**
 * Receives Meta's webhooks: answers the verification request, checks signatures, and parses
 * payloads into typed messages and statuses.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/webhooks/create-webhook-endpoint
 */
final class Webhook
{
    public const SIGNATURE_HEADER = 'X-Hub-Signature-256';

    /**
     * Answers Meta's GET verification request: returns the challenge to echo with HTTP 200.
     *
     * PHP turns the dots in `hub.mode` and friends into underscores in `$_GET`, so both
     * spellings are accepted.
     *
     * @param  array<array-key, mixed>  $query
     *
     * @throws InvalidWebhook when the mode or verify token is wrong
     */
    public static function challenge(array $query, #[SensitiveParameter] string $verifyToken): string
    {
        $mode = $query['hub.mode'] ?? $query['hub_mode'] ?? null;
        $token = $query['hub.verify_token'] ?? $query['hub_verify_token'] ?? null;
        $challenge = $query['hub.challenge'] ?? $query['hub_challenge'] ?? null;

        if ($mode !== 'subscribe' || ! is_string($token) || ! hash_equals($verifyToken, $token) || ! is_string($challenge)) {
            throw InvalidWebhook::verificationFailed();
        }

        return $challenge;
    }

    /**
     * Whether the X-Hub-Signature-256 header is Meta's HMAC of the raw request body.
     * Check the body exactly as received, before any JSON decoding.
     */
    public static function hasValidSignature(string $payload, ?string $signature, #[SensitiveParameter] string $appSecret): bool
    {
        if ($signature === null || ! str_starts_with($signature, 'sha256=')) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $payload, $appSecret), strtolower(substr($signature, 7)));
    }

    /**
     * Checks the signature, then parses the payload.
     *
     * @throws InvalidWebhook when the signature is missing or wrong, or the payload unreadable
     */
    public static function verifyAndParse(string $payload, ?string $signature, #[SensitiveParameter] string $appSecret): Notification
    {
        if ($signature === null || $signature === '') {
            throw InvalidWebhook::signatureMissing();
        }

        if (! self::hasValidSignature($payload, $signature, $appSecret)) {
            throw InvalidWebhook::signatureMismatch();
        }

        return self::parse($payload);
    }

    /**
     * Parses a payload without checking its signature: for payloads already verified.
     *
     * @throws InvalidWebhook when the payload is not a JSON object
     */
    public static function parse(string $payload): Notification
    {
        try {
            $data = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw InvalidWebhook::unreadable($exception);
        }

        if (! is_array($data) || array_is_list($data)) {
            throw InvalidWebhook::unreadable();
        }

        /** @var array<string, mixed> $data */
        return Notification::from($data);
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows;

use JsonException;
use JsonSerializable;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;

/**
 * Turns a Flow JSON given as a string, an array or a JsonSerializable into the string Meta
 * takes, checking that it is a JSON object.
 *
 * @internal
 */
final class FlowJson
{
    public const MAX_BYTES = 10 * 1024 * 1024;

    /**
     * @param  string|array<string, mixed>|JsonSerializable  $flowJson
     */
    public static function encode(string|array|JsonSerializable $flowJson): string
    {
        try {
            $json = is_string($flowJson)
                ? $flowJson
                : json_encode($flowJson, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

            $decoded = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw InvalidRequest::invalid('Flow JSON', 'is not valid JSON');
        }

        if (! is_object($decoded)) {
            throw InvalidRequest::invalid('Flow JSON', 'must be a JSON object');
        }

        if (strlen($json) > self::MAX_BYTES) {
            throw InvalidRequest::invalid('Flow JSON', 'must be at most 10 MB');
        }

        return $json;
    }
}

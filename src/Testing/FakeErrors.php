<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;

/**
 * @internal
 */
final class FakeErrors
{
    /**
     * The error the Graph API returns for an ID it doesn't know.
     */
    public static function unknownObject(string $id): GraphException
    {
        return GraphException::from([
            'message' => "Unsupported get request. Object with ID '{$id}' does not exist.",
            'type' => 'GraphMethodException',
            'code' => 100,
            'error_subcode' => 33,
        ], 400);
    }
}

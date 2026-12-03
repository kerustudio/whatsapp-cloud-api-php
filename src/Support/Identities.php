<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidIdentifier;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\PhoneNumber;
use KeruStudio\WhatsAppCloudApi\Identity\User;

/**
 * @internal
 */
final class Identities
{
    /**
     * A user from webhook fields, ignoring any that are malformed; null when none is usable.
     */
    public static function user(
        ?string $phone,
        ?string $userId,
        ?string $parentUserId,
        ?string $username = null,
        ?string $name = null,
    ): ?User {
        $phone = self::phone($phone);
        $userId = Bsuid::tryFrom($userId);
        $parentUserId = Bsuid::tryFrom($parentUserId);

        if ($phone === null && ! $userId instanceof Bsuid && ! $parentUserId instanceof Bsuid) {
            return null;
        }

        return new User($phone, $userId, $parentUserId, $username, $name);
    }

    public static function phone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        try {
            return PhoneNumber::normalise($phone);
        } catch (InvalidIdentifier) {
            return null;
        }
    }
}

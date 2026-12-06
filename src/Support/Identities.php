<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Support;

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
     * A user from webhook fields, ignoring any that are malformed, or null when none is
     * usable.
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

    /**
     * How bulk requests name a user: `user` with a phone number when known, else `user_id`
     * with a BSUID. Never both, and never a BSUID in `user`, as Meta asks.
     *
     * @return array{user: string}|array{user_id: string}
     */
    public static function reference(User|Bsuid|string $user): array
    {
        if (is_string($user)) {
            $user = Bsuid::isValid($user) ? Bsuid::from($user) : User::withPhone($user);
        }

        if ($user instanceof Bsuid) {
            return ['user_id' => $user->value];
        }

        if ($user->phone !== null) {
            return ['user' => $user->phone];
        }

        $userId = $user->userId ?? $user->parentUserId ?? throw InvalidIdentifier::userWithoutIdentifier();

        return ['user_id' => $userId->value];
    }

    /**
     * A user from an API or webhook object with `wa_id`, `user_id`, `parent_user_id` and
     * `username` fields, as groups and blocklists return them. Without those, the `input`
     * of a bulk request names the user: a phone number or a BSUID.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromObject(array $data): ?User
    {
        $user = self::user(
            Data::string($data, 'wa_id'),
            Data::string($data, 'user_id'),
            Data::string($data, 'parent_user_id'),
            Data::string($data, 'username'),
        );

        if ($user instanceof User) {
            return $user;
        }

        $input = Data::string($data, 'input');

        return $input !== null && Bsuid::isValid($input) ? self::user(null, $input, null) : self::user($input, null, null);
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

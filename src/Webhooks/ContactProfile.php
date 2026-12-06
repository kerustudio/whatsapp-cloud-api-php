<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Identities;

/**
 * A WhatsApp user from a webhook's `contacts` array: who wrote, or who a status is about.
 */
final readonly class ContactProfile
{
    public function __construct(
        public ?User $user,
        public ?string $identityKeyHash,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $profile = Data::object($data, 'profile');

        return new self(
            Identities::user(
                Data::string($data, 'wa_id'),
                Data::string($data, 'user_id'),
                Data::string($data, 'parent_user_id'),
                Data::string($profile, 'username'),
                Data::string($profile, 'name'),
            ),
            Data::string($data, 'identity_key_hash'),
        );
    }

    /**
     * The profile of the user identified by these webhook fields, if the webhook has one.
     *
     * @param  list<self>  $profiles
     */
    public static function find(array $profiles, ?string $phone, ?Bsuid $userId): ?self
    {
        foreach ($profiles as $profile) {
            if ($profile->matches($phone, $userId)) {
                return $profile;
            }
        }

        return null;
    }

    /**
     * Whether this profile belongs to the user identified by these webhook fields.
     */
    public function matches(?string $phone, ?Bsuid $userId): bool
    {
        if (! $this->user instanceof User) {
            return false;
        }

        if ($userId instanceof Bsuid && $this->user->userId instanceof Bsuid) {
            return $this->user->userId->equals($userId);
        }

        return $phone !== null && $this->user->phone === $phone;
    }
}

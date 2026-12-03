<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\BusinessProfileContract;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\BusinessProfileUpdate;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\BusinessProfileInfo;

/**
 * Keeps the profile in memory. A new profile picture shows as its handle.
 */
final class BusinessProfileFake implements BusinessProfileContract
{
    /** @var array<string, mixed> */
    private array $profile = [];

    public function retrieve(): BusinessProfileInfo
    {
        return BusinessProfileInfo::from($this->profile);
    }

    public function update(BusinessProfileUpdate $changes): void
    {
        $fields = $changes->toArray();

        if (isset($fields['profile_picture_handle'])) {
            $fields['profile_picture_url'] = $fields['profile_picture_handle'];
        }

        $this->profile = [...$this->profile, ...$fields];
    }
}

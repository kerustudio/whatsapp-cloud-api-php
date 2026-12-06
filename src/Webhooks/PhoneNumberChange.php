<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

/**
 * A change that carries updates for one business phone number, named by its metadata.
 */
interface PhoneNumberChange extends ChangeValue
{
    /**
     * @return list<Update>
     */
    public function updates(): array;

    public function phoneNumberId(): ?string;
}

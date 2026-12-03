<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;

/**
 * A change to the user's account: a new phone number (`user_changed_number`) or a new BSUID
 * (`user_changed_user_id`). Update stored identifiers from the previous ones to the new ones.
 */
final class SystemMessage extends IncomingMessage
{
    public const USER_CHANGED_NUMBER = 'user_changed_number';

    public const USER_CHANGED_USER_ID = 'user_changed_user_id';

    public function __construct(
        Envelope $envelope,
        public readonly ?string $systemType,
        public readonly ?string $body,
        public readonly ?string $newPhone,
        public readonly ?Bsuid $userId,
        public readonly ?Bsuid $parentUserId,
        public readonly ?Bsuid $previousUserId,
        public readonly ?Bsuid $previousParentUserId,
    ) {
        parent::__construct($envelope);
    }

    public function isNumberChange(): bool
    {
        return $this->systemType === self::USER_CHANGED_NUMBER;
    }

    public function isUserIdChange(): bool
    {
        return $this->systemType === self::USER_CHANGED_USER_ID;
    }
}

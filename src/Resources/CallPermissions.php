<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\CallPermissionsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\Recipient;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Responses\Calling\CallPermissionInfo;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * Users' permissions for the client's phone number to call them.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/calling/user-call-permissions#get-current-call-permission-state
 */
final readonly class CallPermissions implements CallPermissionsContract
{
    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
    ) {}

    /**
     * The user's permission and the limits on asking and calling, found by phone number
     * when known, otherwise by BSUID.
     */
    public function retrieve(User|Bsuid|string $user): CallPermissionInfo
    {
        $recipient = Recipient::from($user);

        $query = match (true) {
            $recipient->to !== null => ['user_wa_id' => $recipient->to],
            $recipient->bsuid instanceof Bsuid => ['recipient' => $recipient->bsuid->value],
            default => throw InvalidRequest::invalid('call permission lookup', 'needs a phone number or BSUID'),
        };

        return CallPermissionInfo::from($this->transporter->request(Payload::get($this->phoneNumberId.'/call_permissions', $query)));
    }
}

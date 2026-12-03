<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Calling\CallPermissionStatus;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\CallPermissionsContract;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\Recipient;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Responses\Calling\CallAction;
use KeruStudio\WhatsAppCloudApi\Responses\Calling\CallPermissionInfo;

/**
 * Holds the permissions a test grants. Users start without permission; the business may
 * then ask, and may call once permission is granted.
 */
final class CallPermissionsFake implements CallPermissionsContract
{
    /** @var array<string, array{status: CallPermissionStatus, expiresAt: ?DateTimeImmutable}> */
    private array $permissions = [];

    public function grant(User|Bsuid|string $user, CallPermissionStatus $status, ?DateTimeImmutable $expiresAt = null): void
    {
        $this->permissions[$this->key($user)] = ['status' => $status, 'expiresAt' => $expiresAt];
    }

    public function retrieve(User|Bsuid|string $user): CallPermissionInfo
    {
        $permission = $this->permissions[$this->key($user)] ?? ['status' => CallPermissionStatus::NoPermission, 'expiresAt' => null];
        $mayCall = $permission['status'] !== CallPermissionStatus::NoPermission;

        return new CallPermissionInfo($permission['status']->value, $permission['expiresAt'], [
            new CallAction(CallAction::SEND_CALL_PERMISSION_REQUEST, true, []),
            new CallAction(CallAction::START_CALL, $mayCall, []),
        ]);
    }

    private function key(User|Bsuid|string $user): string
    {
        $recipient = Recipient::from($user);

        if ($recipient->to !== null) {
            return $recipient->to;
        }

        return $recipient->bsuid instanceof Bsuid ? $recipient->bsuid->value : '';
    }
}

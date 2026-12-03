<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Calling;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Calling\CallPermissionStatus;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * Whether the business may call a user, and whether it may ask or call now.
 */
final readonly class CallPermissionInfo
{
    /**
     * @param  list<CallAction>  $actions
     */
    public function __construct(
        public ?string $statusValue,
        public ?DateTimeImmutable $expiresAt,
        public array $actions,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $permission = Data::object($data, 'permission');

        return new self(
            Data::string($permission, 'status'),
            Data::time($permission, 'expiration_time'),
            array_map(CallAction::from(...), Data::objects($data, 'actions')),
        );
    }

    public function status(): ?CallPermissionStatus
    {
        return $this->statusValue === null ? null : CallPermissionStatus::tryFrom($this->statusValue);
    }

    public function canRequestPermission(): bool
    {
        return $this->action(CallAction::SEND_CALL_PERMISSION_REQUEST)?->isAllowed === true;
    }

    public function canStartCall(): bool
    {
        return $this->action(CallAction::START_CALL)?->isAllowed === true;
    }

    public function action(string $name): ?CallAction
    {
        foreach ($this->actions as $action) {
            if ($action->name === $name) {
                return $action;
            }
        }

        return null;
    }
}

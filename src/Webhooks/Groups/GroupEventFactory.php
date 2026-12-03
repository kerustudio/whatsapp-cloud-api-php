<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Groups;

use KeruStudio\WhatsAppCloudApi\Groups\JoinApprovalMode;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Identities;

/**
 * Turns one object of a webhook's `groups` array into a typed event.
 *
 * @internal
 */
final class GroupEventFactory
{
    /**
     * @param  array<string, mixed>  $event
     */
    public static function make(array $event): ?GroupEvent
    {
        $type = Data::string($event, 'type');

        if ($type === null) {
            return null;
        }

        $groupId = Data::string($event, 'group_id');
        $envelope = new GroupEnvelope(
            $type,
            $groupId === null || trim($groupId) === '' ? null : Group::id($groupId),
            Data::time($event, 'timestamp'),
            Data::string($event, 'request_id'),
            ReportedError::listFrom($event),
            $event,
        );

        return match ($type) {
            'group_create' => new GroupCreated(
                $envelope,
                Data::string($event, 'subject'),
                Data::string($event, 'description'),
                Data::string($event, 'invite_link'),
                JoinApprovalMode::tryFrom(Data::string($event, 'join_approval_mode') ?? ''),
            ),
            'group_delete' => new GroupDeleted($envelope),
            'group_participants_add' => new ParticipantsJoined($envelope, Data::string($event, 'reason'), self::users($event, 'added_participants')),
            'group_participants_remove' => new ParticipantsRemoved(
                $envelope,
                Data::string($event, 'initiated_by'),
                self::users($event, 'removed_participants'),
                array_map(
                    static fn (array $failure): FailedParticipant => new FailedParticipant(
                        Data::string($failure, 'input'),
                        Identities::fromObject($failure),
                        ReportedError::listFrom($failure),
                    ),
                    Data::objects($event, 'failed_participants'),
                ),
            ),
            JoinRequestUpdated::CREATED, JoinRequestUpdated::REVOKED => new JoinRequestUpdated(
                $envelope,
                Data::string($event, 'join_request_id'),
                Identities::fromObject($event),
                Data::string($event, 'reason'),
            ),
            'group_settings_update' => new GroupSettingsUpdated(
                $envelope,
                SettingChange::from(Data::object($event, 'group_subject')),
                SettingChange::from(Data::object($event, 'group_description')),
                SettingChange::from(Data::object($event, 'profile_picture')),
            ),
            GroupSuspensionChanged::SUSPENDED, GroupSuspensionChanged::CLEARED => new GroupSuspensionChanged($envelope),
            default => new UnknownGroupEvent($envelope),
        };
    }

    /**
     * @param  array<string, mixed>  $event
     * @return list<User>
     */
    private static function users(array $event, string $key): array
    {
        return array_values(array_filter(
            array_map(Identities::fromObject(...), Data::objects($event, $key)),
            static fn (?User $user): bool => $user instanceof User,
        ));
    }
}

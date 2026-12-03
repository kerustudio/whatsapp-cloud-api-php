<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Groups;

/**
 * The answer to updating a group. Each setting succeeds or fails on its own; settings you
 * didn't change are null.
 */
final class GroupSettingsUpdated extends GroupEvent
{
    public function __construct(
        GroupEnvelope $envelope,
        public readonly ?SettingChange $subject,
        public readonly ?SettingChange $description,
        public readonly ?SettingChange $picture,
    ) {
        parent::__construct($envelope);
    }
}

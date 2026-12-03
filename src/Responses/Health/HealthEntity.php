<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Health;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * One node a message passes through: the app, business, WhatsApp Business Account, phone
 * number, template or flow.
 */
final readonly class HealthEntity
{
    /**
     * @param  list<HealthIssue>  $errors
     * @param  list<string>  $additionalInfo
     */
    public function __construct(
        public ?string $type,
        public ?string $id,
        public ?HealthLevel $canSendMessage,
        public ?HealthLevel $canReceiveCallSip,
        public array $errors,
        public array $additionalInfo,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $info = $data['additional_info'] ?? [];

        return new self(
            Data::string($data, 'entity_type'),
            Data::string($data, 'id'),
            HealthLevel::tryFrom(Data::string($data, 'can_send_message') ?? ''),
            HealthLevel::tryFrom(Data::string($data, 'can_receive_call_sip') ?? ''),
            array_map(HealthIssue::from(...), Data::objects($data, 'errors')),
            is_array($info) ? array_values(array_filter($info, is_string(...))) : [],
        );
    }
}

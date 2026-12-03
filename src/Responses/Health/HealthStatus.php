<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Health;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * Whether messages can be sent, overall and for each node involved.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/support/health-status
 */
final readonly class HealthStatus
{
    /**
     * @param  list<HealthEntity>  $entities
     */
    public function __construct(
        public ?HealthLevel $canSendMessage,
        public array $entities,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            HealthLevel::tryFrom(Data::string($data, 'can_send_message') ?? ''),
            array_map(HealthEntity::from(...), Data::objects($data, 'entities')),
        );
    }

    public function canSend(): bool
    {
        return $this->canSendMessage === HealthLevel::Available || $this->canSendMessage === HealthLevel::Limited;
    }

    /**
     * The issues of every blocked entity.
     *
     * @return list<HealthIssue>
     */
    public function errors(): array
    {
        return array_merge([], ...array_map(static fn (HealthEntity $entity): array => $entity->errors, $this->entities));
    }
}

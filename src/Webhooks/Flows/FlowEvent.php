<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Flows;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Flows\FlowStatus;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Webhooks\ChangeValue;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\DedupesByContent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * A `flows` notification: a status change (also sent when a flow is created, and with a
 * warning when its Flow JSON version is about to freeze) or an endpoint health alert raised
 * or cleared. Metrics are set only for the alerts that report them.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/flows/guides/flowswebhooks
 */
final readonly class FlowEvent implements ChangeValue, Update
{
    use DedupesByContent;

    public const FIELD = 'flows';

    public const STATUS_CHANGE = 'FLOW_STATUS_CHANGE';

    public const CLIENT_ERROR_RATE = 'CLIENT_ERROR_RATE';

    public const ENDPOINT_ERROR_RATE = 'ENDPOINT_ERROR_RATE';

    public const ENDPOINT_LATENCY = 'ENDPOINT_LATENCY';

    public const ENDPOINT_AVAILABILITY = 'ENDPOINT_AVAILABILITY';

    /**
     * @param  list<FlowEndpointError>  $errors
     */
    public function __construct(
        public ?string $event,
        public ?string $flowId,
        public ?string $message,
        public ?string $oldStatusValue,
        public ?string $newStatusValue,
        public ?string $warning,
        public ?string $alertState,
        public ?float $threshold,
        public ?float $errorRate,
        public array $errors,
        public ?int $p50Latency,
        public ?int $p90Latency,
        public ?int $requestsCount,
        public ?float $availability,
        public ?DateTimeImmutable $at = null,
    ) {}

    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        return new self(
            Data::string($value, 'event'),
            Data::id($value, 'flow_id'),
            Data::string($value, 'message'),
            Data::string($value, 'old_status'),
            Data::string($value, 'new_status'),
            Data::string($value, 'warning'),
            Data::string($value, 'alert_state'),
            Data::float($value, 'threshold'),
            Data::float($value, 'error_rate'),
            array_map(FlowEndpointError::from(...), Data::objects($value, 'errors')),
            Data::int($value, 'p50_latency'),
            Data::int($value, 'p90_latency'),
            Data::int($value, 'requests_count'),
            Data::float($value, 'availability'),
            $at,
        );
    }

    public function isStatusChange(): bool
    {
        return $this->event === self::STATUS_CHANGE;
    }

    /**
     * The status before the change, or null when the flow was just created.
     */
    public function oldStatus(): ?FlowStatus
    {
        return FlowStatus::tryFrom($this->oldStatusValue ?? '');
    }

    public function newStatus(): ?FlowStatus
    {
        return FlowStatus::tryFrom($this->newStatusValue ?? '');
    }

    /**
     * Whether a health alert was raised, rather than cleared.
     */
    public function isAlertActive(): bool
    {
        return $this->alertState === 'ACTIVATED';
    }
}

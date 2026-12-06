<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Partners;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Partners\SolutionStatus;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Webhooks\ChangeValue;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\DedupesByContent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * A multi-partner solution was created or updated. The event is `SOLUTION_CREATED` or
 * `SOLUTION_UPDATED`.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/webhooks/reference/partner_solutions
 */
final readonly class PartnerSolutionUpdate implements ChangeValue, Update
{
    use DedupesByContent;

    public const FIELD = 'partner_solutions';

    public function __construct(
        public ?string $event,
        public ?string $solutionId,
        public ?string $solutionStatus,
        public ?DateTimeImmutable $at = null,
    ) {}

    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        return new self(Data::string($value, 'event'), Data::id($value, 'solution_id'), Data::string($value, 'solution_status'), $at);
    }

    public function status(): ?SolutionStatus
    {
        return SolutionStatus::tryFrom($this->solutionStatus ?? '');
    }
}

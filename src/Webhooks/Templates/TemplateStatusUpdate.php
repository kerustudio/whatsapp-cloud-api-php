<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Templates;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateCategory;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateStatus;
use KeruStudio\WhatsAppCloudApi\Webhooks\ChangeValue;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\DedupesByContent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * A template's review or lifecycle moved on: approved, rejected, paused, disabled, archived
 * and so on. The event stays as sent, since some events (such as `FLAGGED` or `REINSTATED`)
 * are not statuses.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/webhooks/reference/message_template_status_update
 */
final readonly class TemplateStatusUpdate implements ChangeValue, Update
{
    use DedupesByContent;

    public const FIELD = 'message_template_status_update';

    public function __construct(
        public ?string $event,
        public ?string $templateId,
        public ?string $templateName,
        public ?string $language,
        public ?string $categoryValue,
        public ?string $reason,
        public ?DateTimeImmutable $disabledAt,
        public ?string $pauseTitle,
        public ?string $pauseDescription,
        public ?string $rejectionDetail,
        public ?string $recommendation,
        public ?DateTimeImmutable $at = null,
    ) {}

    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        $reason = Data::string($value, 'reason');
        $other = Data::object($value, 'other_info');
        $rejection = Data::object($value, 'rejection_info');

        return new self(
            Data::string($value, 'event'),
            Data::id($value, 'message_template_id'),
            Data::string($value, 'message_template_name'),
            Data::string($value, 'message_template_language'),
            Data::string($value, 'message_template_category'),
            $reason === 'NONE' ? null : $reason,
            Data::time(Data::object($value, 'disable_info'), 'disable_date'),
            Data::string($other, 'title'),
            Data::string($other, 'description'),
            Data::string($rejection, 'reason'),
            Data::string($rejection, 'recommendation'),
            $at,
        );
    }

    /**
     * The template's new status, when the event is one.
     */
    public function status(): ?TemplateStatus
    {
        return TemplateStatus::tryFrom($this->event ?? '');
    }

    public function category(): ?TemplateCategory
    {
        return TemplateCategory::tryFrom($this->categoryValue ?? '');
    }

    public function isApproved(): bool
    {
        return $this->status() === TemplateStatus::Approved;
    }

    public function isRejected(): bool
    {
        return $this->status() === TemplateStatus::Rejected;
    }
}

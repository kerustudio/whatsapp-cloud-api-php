<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Templates;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\QualityRating;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Webhooks\ChangeValue;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\DedupesByContent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * A template's quality score changed, from how recipients responded to it.
 */
final readonly class TemplateQualityUpdate implements ChangeValue, Update
{
    use DedupesByContent;

    public const FIELD = 'message_template_quality_update';

    public function __construct(
        public ?string $templateId,
        public ?string $templateName,
        public ?string $language,
        public ?string $previousScore,
        public ?string $newScore,
        public ?DateTimeImmutable $at = null,
    ) {}

    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        return new self(
            Data::id($value, 'message_template_id'),
            Data::string($value, 'message_template_name'),
            Data::string($value, 'message_template_language'),
            Data::string($value, 'previous_quality_score'),
            Data::string($value, 'new_quality_score'),
            $at,
        );
    }

    public function previous(): ?QualityRating
    {
        return QualityRating::tryFrom($this->previousScore ?? '');
    }

    public function new(): ?QualityRating
    {
        return QualityRating::tryFrom($this->newScore ?? '');
    }
}

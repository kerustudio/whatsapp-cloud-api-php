<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Templates;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateCategory;
use KeruStudio\WhatsAppCloudApi\Webhooks\ChangeValue;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\DedupesByContent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * Meta recategorised a template, or will in 24 hours. An impending change names the correct
 * category and when it applies. A completed one names the previous category.
 */
final readonly class TemplateCategoryUpdate implements ChangeValue, Update
{
    use DedupesByContent;

    public const FIELD = 'template_category_update';

    public function __construct(
        public ?string $templateId,
        public ?string $templateName,
        public ?string $language,
        public ?string $previousCategory,
        public ?string $newCategory,
        public ?string $correctCategory,
        public ?DateTimeImmutable $changesAt,
        public ?DateTimeImmutable $at = null,
    ) {}

    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        return new self(
            Data::id($value, 'message_template_id'),
            Data::string($value, 'message_template_name'),
            Data::string($value, 'message_template_language'),
            Data::string($value, 'previous_category'),
            Data::string($value, 'new_category'),
            Data::string($value, 'correct_category'),
            Data::time($value, 'category_update_timestamp'),
            $at,
        );
    }

    /**
     * Whether the change is still to come, at {@see $changesAt}.
     */
    public function isImpending(): bool
    {
        return $this->correctCategory !== null;
    }

    /**
     * The category the template has after this notice: the correct one for an impending
     * change, the new one for a completed change.
     */
    public function category(): ?TemplateCategory
    {
        return TemplateCategory::tryFrom(($this->isImpending() ? $this->correctCategory : $this->newCategory) ?? '');
    }
}

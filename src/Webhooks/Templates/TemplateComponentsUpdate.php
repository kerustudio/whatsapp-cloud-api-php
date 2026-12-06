<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Templates;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Webhooks\ChangeValue;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\DedupesByContent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * A template's text or buttons were edited. Meta reports the header text, body, footer and URL
 * or phone number buttons. Buttons stay as sent.
 */
final readonly class TemplateComponentsUpdate implements ChangeValue, Update
{
    use DedupesByContent;

    public const FIELD = 'message_template_components_update';

    /**
     * @param  list<array<string, mixed>>  $buttons
     */
    public function __construct(
        public ?string $templateId,
        public ?string $templateName,
        public ?string $language,
        public ?string $header,
        public ?string $body,
        public ?string $footer,
        public array $buttons,
        public ?DateTimeImmutable $at = null,
    ) {}

    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        return new self(
            Data::id($value, 'message_template_id'),
            Data::string($value, 'message_template_name'),
            Data::string($value, 'message_template_language'),
            Data::string($value, 'message_template_title'),
            Data::string($value, 'message_template_element'),
            Data::string($value, 'message_template_footer'),
            Data::objects($value, 'message_template_buttons'),
            $at,
        );
    }
}

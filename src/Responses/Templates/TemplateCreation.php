<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Templates;

use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateCategory;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateStatus;

/**
 * Meta received the template. Review usually ends within minutes and is reported by the
 * `message_template_status_update` webhook. The category may differ from the one asked for.
 */
final readonly class TemplateCreation
{
    public function __construct(
        public string $id,
        public ?string $statusValue,
        public ?string $categoryValue,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws UnexpectedResponse when Meta's answer has no template ID
     */
    public static function from(array $data): self
    {
        return new self(
            Data::string($data, 'id') ?? throw UnexpectedResponse::missing('template ID', $data),
            Data::string($data, 'status'),
            Data::string($data, 'category'),
        );
    }

    public function status(): ?TemplateStatus
    {
        return TemplateStatus::tryFrom(strtoupper($this->statusValue ?? ''));
    }

    public function category(): ?TemplateCategory
    {
        return TemplateCategory::tryFrom(strtoupper($this->categoryValue ?? ''));
    }
}

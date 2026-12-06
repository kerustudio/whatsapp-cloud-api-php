<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Templates;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A template group, with the first page of its templates.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/template-groups#get-a-template-group
 */
final readonly class TemplateGroupInfo
{
    /**
     * @param  Page<TemplateInfo>  $templates
     */
    public function __construct(
        public string $id,
        public ?string $name,
        public ?string $description,
        public ?DateTimeImmutable $createdAt,
        public ?DateTimeImmutable $updatedAt,
        public Page $templates,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws UnexpectedResponse when Meta's answer has no template group ID
     */
    public static function from(array $data): self
    {
        $templates = Data::object($data, 'whatsapp_business_templates');

        return new self(
            Data::id($data, 'id') ?? throw UnexpectedResponse::missing('template group ID', $data),
            Data::string($data, 'name'),
            Data::string($data, 'description'),
            Data::time($data, 'creation_time'),
            Data::time($data, 'update_time'),
            Page::from($templates, Data::objects($templates, 'data'), TemplateInfo::from(...)),
        );
    }
}

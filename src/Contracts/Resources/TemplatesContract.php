<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateCreation;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateInfo;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateDefinition;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateUpdate;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateStatus;

interface TemplatesContract
{
    /**
     * @return Page<TemplateInfo>
     */
    public function list(?string $name = null, ?TemplateStatus $status = null, ?int $limit = null, ?string $after = null, ?string $before = null): Page;

    public function retrieve(string $templateId): TemplateInfo;

    public function create(TemplateDefinition $template): TemplateCreation;

    public function update(string $templateId, TemplateUpdate $changes): void;

    public function delete(string $name): void;

    public function deleteById(string $templateId, string $name): void;

    public function deleteMany(string ...$templateIds): void;
}

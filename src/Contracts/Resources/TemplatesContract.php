<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Responses\MarketingMessages\TemplateOptimization;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\LibraryTemplateInfo;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateBatchResult;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateComparison;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateCreation;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateInfo;
use KeruStudio\WhatsAppCloudApi\Templates\ComparisonWindow;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateDefinition;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateUpdate;
use KeruStudio\WhatsAppCloudApi\Templates\Library\LibraryTemplate;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateCategory;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateStatus;

interface TemplatesContract
{
    /**
     * @return Page<TemplateInfo>
     */
    public function list(?string $name = null, ?TemplateStatus $status = null, ?int $limit = null, ?string $after = null, ?string $before = null): Page;

    public function optimization(string $templateId): TemplateOptimization;

    public function retrieve(string $templateId): TemplateInfo;

    public function create(TemplateDefinition $template): TemplateCreation;

    public function update(string $templateId, TemplateUpdate $changes): void;

    public function delete(string $name): void;

    public function deleteById(string $templateId, string $name): void;

    public function deleteMany(string ...$templateIds): void;

    /**
     * @return Page<LibraryTemplateInfo>
     */
    public function searchLibrary(?string $search = null, ?string $topic = null, ?string $useCase = null, ?string $industry = null, ?string $language = null, ?string $name = null, ?TemplateCategory $category = null, ?int $limit = null, ?string $after = null): Page;

    public function createFromLibrary(LibraryTemplate $template): TemplateCreation;

    public function compare(string $templateId, string $otherTemplateId, ComparisonWindow $window = ComparisonWindow::Month): TemplateComparison;

    public function archive(string ...$templateIds): TemplateBatchResult;

    public function unarchive(string ...$templateIds): TemplateBatchResult;

    /**
     * @param  list<string>  $templateIds
     */
    public function migrateFrom(string $sourceAccountId, array $templateIds = [], ?int $page = null, ?int $count = null): TemplateBatchResult;
}

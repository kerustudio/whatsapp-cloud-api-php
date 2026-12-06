<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\TemplatesContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Responses\MarketingMessages\TemplateOptimization;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\LibraryTemplateInfo;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateBatchResult;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateComparison;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateCreation;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateInfo;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Templates\ComparisonWindow;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateDefinition;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateUpdate;
use KeruStudio\WhatsAppCloudApi\Templates\Library\LibraryTemplate;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateCategory;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateStatus;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * The message templates of a WhatsApp Business Account: list, create, edit and delete.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/template-management
 */
final readonly class Templates implements TemplatesContract
{
    public const MAX_IDS_PER_DELETE = 100;

    public const MAX_IDS_PER_ARCHIVE = 100;

    public const MAX_TEMPLATES_PER_MIGRATION = 500;

    private const LIBRARY = 'message_template_library';

    public function __construct(
        private TransporterContract $transporter,
        private string $businessAccountId,
    ) {}

    /**
     * Templates with every field this package reads, optionally only those with a name or
     * status.
     *
     * @return Page<TemplateInfo>
     */
    public function list(?string $name = null, ?TemplateStatus $status = null, ?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::positive($limit, 'page size');

        $query = ['fields' => TemplateInfo::FIELDS, ...Page::query($limit, $after, $before)];

        if ($name !== null) {
            $query['name'] = Guard::filled($name, 'template name');
        }

        if ($status instanceof TemplateStatus) {
            $query['status'] = $status->value;
        }

        $data = $this->transporter->request(Payload::get($this->path(), $query));

        return Page::from($data, Data::objects($data, 'data'), TemplateInfo::from(...));
    }

    /**
     * The template's automatic creative optimizations and max price, from the Marketing
     * Messages API.
     */
    public function optimization(string $templateId): TemplateOptimization
    {
        return TemplateOptimization::from($this->transporter->request(Payload::get(Guard::filled($templateId, 'template ID'), ['fields' => TemplateOptimization::FIELDS])));
    }

    public function retrieve(string $templateId): TemplateInfo
    {
        $data = $this->transporter->request(Payload::get(Guard::filled($templateId, 'template ID'), ['fields' => TemplateInfo::FIELDS]));

        return TemplateInfo::from($data) ?? throw UnexpectedResponse::missing('template ID', $data);
    }

    public function create(TemplateDefinition $template): TemplateCreation
    {
        return TemplateCreation::from($this->transporter->request(Payload::post($this->path(), $template->toArray())));
    }

    /**
     * Template Library templates, optionally only those matching a search of their name and
     * content, or a topic, use case, industry, language, name or category.
     *
     * @return Page<LibraryTemplateInfo>
     */
    public function searchLibrary(
        ?string $search = null,
        ?string $topic = null,
        ?string $useCase = null,
        ?string $industry = null,
        ?string $language = null,
        ?string $name = null,
        ?TemplateCategory $category = null,
        ?int $limit = null,
        ?string $after = null,
    ): Page {
        Guard::positive($limit, 'page size');

        $query = array_filter([
            'search' => $search,
            'topic' => $topic,
            'usecase' => $useCase,
            'industry' => $industry,
            'language' => $language,
            'name' => $name,
            'category' => $category?->value,
            ...Page::query($limit, $after, null),
        ], static fn (int|string|null $value): bool => $value !== null && $value !== '');

        $data = $this->transporter->request(Payload::get(self::LIBRARY, $query));

        return Page::from($data, Data::objects($data, 'data'), LibraryTemplateInfo::from(...));
    }

    /**
     * Library templates are already categorized, so Meta usually approves them at once.
     */
    public function createFromLibrary(LibraryTemplate $template): TemplateCreation
    {
        return TemplateCreation::from($this->transporter->request(Payload::post($this->path(), $template->toArray())));
    }

    /**
     * Two templates of the account, by how often each was blocked for how often it was sent.
     * Each needs at least 1,000 sends in the window.
     *
     * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/template-comparison
     */
    public function compare(string $templateId, string $otherTemplateId, ComparisonWindow $window = ComparisonWindow::Month): TemplateComparison
    {
        $end = time();

        $data = $this->transporter->request(Payload::get(Guard::filled($templateId, 'template ID').'/compare', [
            'template_ids' => '['.$this->ids([$otherTemplateId], 1)[0].']',
            'start' => $end - $window->seconds(),
            'end' => $end,
        ]));

        return TemplateComparison::from($data);
    }

    /**
     * Archives up to 100 approved or rejected templates. They can't be sent, and Meta deletes
     * them after 28 days unless they are unarchived.
     *
     * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/template-archival
     */
    public function archive(string ...$templateIds): TemplateBatchResult
    {
        return $this->batch('archive', 'archived_templates', $templateIds);
    }

    /**
     * Restores up to 100 templates archived in the last 28 days to their earlier status, or
     * to approved, and restarts their 12 months before auto-archival.
     */
    public function unarchive(string ...$templateIds): TemplateBatchResult
    {
        return $this->batch('unarchive', 'unarchived_templates', $templateIds);
    }

    /**
     * Recreates approved templates with a green or unknown quality rating from another account
     * of the same business in this one. Without IDs, it migrates up to 500 templates per page,
     * counted from 0.
     *
     * @param  list<string>  $templateIds
     *
     * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/template-migration
     */
    public function migrateFrom(string $sourceAccountId, array $templateIds = [], ?int $page = null, ?int $count = null): TemplateBatchResult
    {
        $body = array_filter([
            'source_waba_id' => Guard::filled($sourceAccountId, 'source business account ID'),
            'page_number' => Guard::range($page, 0, PHP_INT_MAX, 'migration page'),
            'count' => Guard::range($count, 1, self::MAX_TEMPLATES_PER_MIGRATION, 'migration count'),
            'template_ids' => $templateIds === [] ? null : $this->ids($templateIds, self::MAX_TEMPLATES_PER_MIGRATION),
        ], static fn (array|int|string|null $value): bool => $value !== null);

        $data = $this->transporter->request(Payload::post($this->businessAccountId.'/migrate_message_templates', $body));

        return TemplateBatchResult::from($data, 'migrated_templates');
    }

    /**
     * Approved templates can be edited 10 times in 30 days, and once in 24 hours.
     */
    public function update(string $templateId, TemplateUpdate $changes): void
    {
        $this->transporter->request(Payload::post(Guard::filled($templateId, 'template ID'), $changes->toArray()));
    }

    /**
     * Deletes every template with the name, in every language. An approved template's
     * name can't be used again for 30 days.
     */
    public function delete(string $name): void
    {
        $this->transporter->request(Payload::delete($this->path(), ['name' => Guard::filled($name, 'template name')]));
    }

    /**
     * Deletes one language of a template: Meta asks for both its ID and name.
     */
    public function deleteById(string $templateId, string $name): void
    {
        $this->transporter->request(Payload::delete($this->path(), [
            'hsm_id' => Guard::filled($templateId, 'template ID'),
            'name' => Guard::filled($name, 'template name'),
        ]));
    }

    /**
     * Deletes up to 100 templates. If any ID is invalid, none are deleted.
     */
    public function deleteMany(string ...$templateIds): void
    {
        $this->transporter->request(Payload::delete($this->path(), ['hsm_ids' => '['.implode(',', $this->ids($templateIds, self::MAX_IDS_PER_DELETE)).']']));
    }

    /**
     * @param  array<array-key, string>  $templateIds
     */
    private function batch(string $action, string $succeededKey, array $templateIds): TemplateBatchResult
    {
        $data = $this->transporter->request(Payload::post($this->path().'/'.$action, ['hsm_ids' => $this->ids($templateIds, self::MAX_IDS_PER_ARCHIVE)]));

        return TemplateBatchResult::from($data, $succeededKey);
    }

    /**
     * @param  array<array-key, string>  $templateIds
     * @return list<string>
     */
    private function ids(array $templateIds, int $max): array
    {
        $templateIds = array_values($templateIds);
        Guard::count($templateIds, 1, $max, 'template IDs');

        foreach ($templateIds as $templateId) {
            if (preg_match('/^\d+$/', $templateId) !== 1) {
                throw InvalidRequest::invalid("template ID [{$templateId}]", 'is not numeric');
            }
        }

        return $templateIds;
    }

    private function path(): string
    {
        return $this->businessAccountId.'/message_templates';
    }
}

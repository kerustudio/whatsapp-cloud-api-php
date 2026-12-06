<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\TemplatesContract;
use KeruStudio\WhatsAppCloudApi\MarketingMessages\MaxPrice;
use KeruStudio\WhatsAppCloudApi\Resources\Templates;
use KeruStudio\WhatsAppCloudApi\Responses\MarketingMessages\CreativeFeatureEnrolment;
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

/**
 * Keeps templates in memory. New templates are PENDING, as with Meta, until a test moves
 * them on with {@see setStatus()}. Definitions are still checked, so invalid ones fail.
 */
final class TemplatesFake implements TemplatesContract
{
    /**
     * Templates by ID. PHP turns the numeric IDs into integer keys.
     *
     * @var array<array-key, array<string, mixed>>
     */
    private array $templates = [];

    private int $sequence = 0;

    /**
     * The status each archived template had before, by ID.
     *
     * @var array<array-key, string>
     */
    private array $archivedFrom = [];

    /** @var list<LibraryTemplateInfo> */
    private array $library = [];

    /** @var array<string, TemplateComparison> */
    private array $comparisons = [];

    /** @var list<array{sourceAccountId: string, templateIds: list<string>}> */
    private array $migrations = [];

    /** @var array<array-key, array<string, bool>> */
    private array $creativeFeatures = [];

    /** @var array<array-key, MaxPrice|null> */
    private array $maxPrices = [];

    /**
     * Every matching template on one page.
     *
     * @return Page<TemplateInfo>
     */
    public function list(?string $name = null, ?TemplateStatus $status = null, ?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::positive($limit, 'page size');

        $templates = [];

        foreach ($this->templates as $template) {
            $info = TemplateInfo::from($template);

            if ($info instanceof TemplateInfo && ($name === null || $info->name === $name) && (! $status instanceof TemplateStatus || $info->status() === $status)) {
                $templates[] = $info;
            }
        }

        return new Page($templates, null, null, false);
    }

    public function retrieve(string $templateId): TemplateInfo
    {
        $template = $this->templates[$templateId] ?? throw FakeErrors::unknownObject($templateId);

        return TemplateInfo::from($template) ?? throw FakeErrors::unknownObject($templateId);
    }

    public function create(TemplateDefinition $template): TemplateCreation
    {
        $body = $template->toArray();
        $id = (string) (1_000_000_000_000_000 + ++$this->sequence);

        $this->templates[$id] = [...$body, 'id' => $id, 'status' => TemplateStatus::Pending->value];
        $this->rememberOptimization($id, $body);

        return new TemplateCreation($id, TemplateStatus::Pending->value, $template->category->value);
    }

    public function update(string $templateId, TemplateUpdate $changes): void
    {
        $this->retrieve($templateId);

        $body = $changes->toArray();

        $this->templates[$templateId] = [...$this->templates[$templateId], ...$body];
        $this->rememberOptimization($templateId, $body);
    }

    /**
     * Creative features start on for every template, as Meta's do, so only opt-outs and
     * opt-ins sent for the template are reported.
     */
    public function optimization(string $templateId): TemplateOptimization
    {
        $this->retrieve($templateId);

        return new TemplateOptimization(
            new CreativeFeatureEnrolment($this->creativeFeatures[$templateId] ?? []),
            $this->maxPrices[$templateId] ?? null,
        );
    }

    public function delete(string $name): void
    {
        $this->templates = array_filter($this->templates, static fn (array $template): bool => ($template['name'] ?? null) !== $name);
    }

    public function deleteById(string $templateId, string $name): void
    {
        if ($this->retrieve($templateId)->name !== $name) {
            throw FakeErrors::unknownObject($templateId);
        }

        unset($this->templates[$templateId]);
    }

    /**
     * As with Meta, nothing is deleted when any ID is unknown.
     */
    public function deleteMany(string ...$templateIds): void
    {
        Guard::count($templateIds, 1, Templates::MAX_IDS_PER_DELETE, 'template IDs');

        foreach ($templateIds as $templateId) {
            $this->retrieve($templateId);
        }

        foreach ($templateIds as $templateId) {
            unset($this->templates[$templateId]);
        }
    }

    /**
     * Library templates matching every filter given, with the search found in their name,
     * header or body.
     *
     * @return Page<LibraryTemplateInfo>
     */
    public function searchLibrary(?string $search = null, ?string $topic = null, ?string $useCase = null, ?string $industry = null, ?string $language = null, ?string $name = null, ?TemplateCategory $category = null, ?int $limit = null, ?string $after = null): Page
    {
        Guard::positive($limit, 'page size');

        $matches = array_filter($this->library, static fn (LibraryTemplateInfo $template): bool => ($search === null || str_contains("{$template->name} {$template->header} {$template->body}", $search))
            && ($topic === null || $template->topic === $topic)
            && ($useCase === null || $template->useCase === $useCase)
            && ($industry === null || in_array($industry, $template->industries, true))
            && ($language === null || $template->language === $language)
            && ($name === null || $template->name === $name)
            && (! $category instanceof TemplateCategory || $template->categoryValue === $category->value));

        return new Page(array_values($matches), null, null, false);
    }

    /**
     * As with Meta, the library template must exist, and the new template is approved at once.
     */
    public function createFromLibrary(LibraryTemplate $template): TemplateCreation
    {
        if ($this->searchLibrary(name: $template->libraryTemplateName)->items === []) {
            throw FakeErrors::unknownObject($template->libraryTemplateName);
        }

        $id = (string) (1_000_000_000_000_000 + ++$this->sequence);
        $this->templates[$id] = [...$template->toArray(), 'id' => $id, 'status' => TemplateStatus::Approved->value];

        return new TemplateCreation($id, TemplateStatus::Approved->value, $template->category->value);
    }

    /**
     * The comparison set for the two templates, or an empty one. Both must exist.
     */
    public function compare(string $templateId, string $otherTemplateId, ComparisonWindow $window = ComparisonWindow::Month): TemplateComparison
    {
        $this->retrieve($templateId);
        $this->retrieve($otherTemplateId);

        return $this->comparisons["{$templateId}:{$otherTemplateId}"] ?? new TemplateComparison([], [], []);
    }

    /**
     * Archives approved and rejected templates, and fails the rest with Meta's reasons.
     */
    public function archive(string ...$templateIds): TemplateBatchResult
    {
        return $this->batch($templateIds, function (string $templateId): ?string {
            $status = $this->retrieve($templateId)->status();

            if (! in_array($status, [TemplateStatus::Approved, TemplateStatus::Rejected], true)) {
                return 'Only approved or rejected templates can be archived';
            }

            $this->archivedFrom[$templateId] = $status->value;
            $this->templates[$templateId]['status'] = TemplateStatus::Archived->value;

            return null;
        });
    }

    /**
     * Restores archived templates to their earlier status, and fails the rest with Meta's
     * reason.
     */
    public function unarchive(string ...$templateIds): TemplateBatchResult
    {
        return $this->batch($templateIds, function (string $templateId): ?string {
            if ($this->retrieve($templateId)->status() !== TemplateStatus::Archived) {
                return 'Template is not archived';
            }

            $this->templates[$templateId]['status'] = $this->archivedFrom[$templateId] ?? TemplateStatus::Approved->value;
            unset($this->archivedFrom[$templateId]);

            return null;
        });
    }

    /**
     * Records the migration, and reports every template ID given as migrated.
     */
    public function migrateFrom(string $sourceAccountId, array $templateIds = [], ?int $page = null, ?int $count = null): TemplateBatchResult
    {
        Guard::filled($sourceAccountId, 'source business account ID');
        Guard::count($templateIds, 0, Templates::MAX_TEMPLATES_PER_MIGRATION, 'template IDs');
        Guard::range($count, 1, Templates::MAX_TEMPLATES_PER_MIGRATION, 'migration count');

        $this->migrations[] = ['sourceAccountId' => $sourceAccountId, 'templateIds' => $templateIds];

        return new TemplateBatchResult($templateIds, []);
    }

    /**
     * Adds a template to the library, as Meta publishes them.
     *
     * @param  array<string, mixed>  $fields  as Meta returns them, such as `topic` or `body`
     */
    public function addLibraryTemplate(string $id, string $name, array $fields = []): LibraryTemplateInfo
    {
        $template = LibraryTemplateInfo::from([
            'id' => $id,
            'name' => $name,
            'language' => 'en_US',
            'category' => TemplateCategory::Utility->value,
            ...$fields,
        ]) ?? throw FakeErrors::unknownObject($id);

        $this->library[] = $template;

        return $template;
    }

    /**
     * What comparing the two templates returns, as Meta would measure it.
     */
    public function setComparison(string $templateId, string $otherTemplateId, TemplateComparison $comparison): void
    {
        $this->comparisons["{$templateId}:{$otherTemplateId}"] = $comparison;
    }

    /**
     * @return list<array{sourceAccountId: string, templateIds: list<string>}>
     */
    public function migrations(): array
    {
        return $this->migrations;
    }

    /**
     * Moves a template to a status, as Meta's review would.
     */
    public function setStatus(string $templateId, TemplateStatus $status): void
    {
        $this->retrieve($templateId);

        $this->templates[$templateId]['status'] = $status->value;
    }

    /**
     * Keeps a template's creative features and max price as Meta applies them. A max price
     * without country multipliers keeps the current ones, and an empty set removes them.
     *
     * @param  array<string, mixed>  $body
     */
    private function rememberOptimization(string $templateId, array $body): void
    {
        foreach (Data::object(Data::object($body, 'degrees_of_freedom_spec'), 'creative_features_spec') as $feature => $enrolment) {
            $this->creativeFeatures[$templateId][$feature] = is_array($enrolment) && ($enrolment['enroll_status'] ?? null) === 'OPT_IN';
        }

        if (! array_key_exists('optimization_spec', $body)) {
            return;
        }

        $spec = Data::object($body, 'optimization_spec');
        $amount = Data::int($spec, 'bid_amount');

        if ($amount === null) {
            $this->maxPrices[$templateId] = null;

            return;
        }

        $multipliers = array_key_exists('bid_country_multiplier_overrides', $spec)
            ? array_filter(Data::object($spec, 'bid_country_multiplier_overrides'), is_float(...))
            : ($this->maxPrices[$templateId]->countryMultipliers ?? []);
        $price = MaxPrice::perThousandDeliveries($amount);

        $this->maxPrices[$templateId] = $multipliers === [] ? $price->withoutCountryMultipliers() : $price->withCountryMultipliers($multipliers);
    }

    /**
     * @param  array<array-key, string>  $templateIds
     * @param  callable(string): ?string  $apply  returns why a template failed, or null
     */
    private function batch(array $templateIds, callable $apply): TemplateBatchResult
    {
        Guard::count($templateIds, 1, Templates::MAX_IDS_PER_ARCHIVE, 'template IDs');

        $succeeded = [];
        $failed = [];

        foreach ($templateIds as $templateId) {
            $reason = $apply($templateId);

            if ($reason === null) {
                $succeeded[] = $templateId;
            } else {
                $failed[$templateId] = $reason;
            }
        }

        return new TemplateBatchResult($succeeded, $failed);
    }
}

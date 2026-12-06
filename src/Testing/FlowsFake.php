<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use JsonSerializable;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\FlowsContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Flows\FlowCategory;
use KeruStudio\WhatsAppCloudApi\Flows\FlowJson;
use KeruStudio\WhatsAppCloudApi\Flows\FlowStatus;
use KeruStudio\WhatsAppCloudApi\Resources\Flows;
use KeruStudio\WhatsAppCloudApi\Responses\Flows\FlowAsset;
use KeruStudio\WhatsAppCloudApi\Responses\Flows\FlowCreation;
use KeruStudio\WhatsAppCloudApi\Responses\Flows\FlowInfo;
use KeruStudio\WhatsAppCloudApi\Responses\Flows\FlowMigration;
use KeruStudio\WhatsAppCloudApi\Responses\Flows\FlowPreview;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * Keeps flows in memory and follows Meta's lifecycle: editing a published flow returns it
 * to draft, deprecated flows can't be edited, only drafts are published or deleted,
 * publishing needs a Flow JSON, and only published flows can be deprecated. Flow JSON is
 * checked to be a JSON object but never validated as Meta would, so it reports no errors.
 */
final class FlowsFake implements FlowsContract
{
    /**
     * Flows by ID. PHP turns the numeric IDs into integer keys.
     *
     * @var array<array-key, array{name: string, status: FlowStatus, categories: list<string>, json: ?string, endpoint: ?string}>
     */
    private array $flows = [];

    private int $sequence = 0;

    /**
     * Every flow on one page.
     *
     * @return Page<FlowInfo>
     */
    public function list(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::positive($limit, 'page size');

        $flows = [];

        foreach (array_keys($this->flows) as $id) {
            $flows[] = $this->retrieve((string) $id);
        }

        return new Page($flows, null, null, false);
    }

    public function retrieve(string $flowId, ?string $healthForPhoneNumberId = null): FlowInfo
    {
        $flow = $this->find($flowId);

        $info = FlowInfo::from([
            'id' => $flowId,
            'name' => $flow['name'],
            'status' => $flow['status']->value,
            'categories' => $flow['categories'],
            'validation_errors' => [],
            'endpoint_uri' => $flow['endpoint'],
        ]);

        return $info ?? throw FakeErrors::unknownObject($flowId);
    }

    /**
     * @param  list<FlowCategory>  $categories  at least one
     * @param  string|array<string, mixed>|JsonSerializable|null  $flowJson
     */
    public function create(string $name, array $categories, string|array|JsonSerializable|null $flowJson = null, bool $publish = false, ?string $cloneFlowId = null, ?string $endpointUri = null): FlowCreation
    {
        if ($publish && $flowJson === null) {
            throw InvalidRequest::invalid('flow', 'can only be published on creation with its Flow JSON');
        }

        $json = $flowJson === null ? null : FlowJson::encode($flowJson);

        if ($cloneFlowId !== null) {
            $json ??= $this->find($cloneFlowId)['json'];
        }

        $id = (string) (2_000_000_000_000_000 + ++$this->sequence);

        $this->flows[$id] = [
            'name' => Guard::filled($name, 'flow name'),
            'status' => $publish ? FlowStatus::Published : FlowStatus::Draft,
            'categories' => $this->categoryValues($categories),
            'json' => $json,
            'endpoint' => $endpointUri,
        ];

        return new FlowCreation($id, []);
    }

    /**
     * @param  list<FlowCategory>|null  $categories  at least one when given
     */
    public function update(string $flowId, ?string $name = null, ?array $categories = null, ?string $endpointUri = null, ?string $applicationId = null): void
    {
        if ($name === null && $categories === null && $endpointUri === null && $applicationId === null) {
            throw InvalidRequest::invalid('flow update', 'changes nothing');
        }

        $flow = $this->editable($flowId);

        if ($name !== null) {
            $flow['name'] = Guard::filled($name, 'flow name');
        }

        if ($categories !== null) {
            $flow['categories'] = $this->categoryValues($categories);
        }

        if ($endpointUri !== null) {
            $flow['endpoint'] = $endpointUri;
        }

        $this->flows[$flowId] = $flow;
    }

    /**
     * @param  string|array<string, mixed>|JsonSerializable  $flowJson
     */
    public function updateJson(string $flowId, string|array|JsonSerializable $flowJson): array
    {
        $this->flows[$flowId] = ['json' => FlowJson::encode($flowJson)] + $this->editable($flowId);

        return [];
    }

    public function preview(string $flowId, bool $invalidate = false): FlowPreview
    {
        $this->find($flowId);

        return new FlowPreview("https://business.facebook.com/wa/manage/flows/{$flowId}/preview/?token=fake", null);
    }

    /**
     * @return Page<FlowAsset>
     */
    public function assets(string $flowId): Page
    {
        $assets = $this->find($flowId)['json'] === null ? [] : [new FlowAsset('flow.json', 'FLOW_JSON', null)];

        return new Page($assets, null, null, false);
    }

    public function publish(string $flowId): void
    {
        $this->draft($flowId, 'publish');

        if ($this->flows[$flowId]['json'] === null) {
            throw FakeErrors::invalidParameter('A flow needs its Flow JSON before it can be published.');
        }

        $this->flows[$flowId]['status'] = FlowStatus::Published;
    }

    public function deprecate(string $flowId): void
    {
        if ($this->find($flowId)['status'] !== FlowStatus::Published) {
            throw FakeErrors::invalidParameter('Only published flows can be deprecated.');
        }

        $this->flows[$flowId]['status'] = FlowStatus::Deprecated;
    }

    public function delete(string $flowId): void
    {
        $this->draft($flowId, 'delete');

        unset($this->flows[$flowId]);
    }

    /**
     * Copies the named flows as if the source account held them, with new IDs.
     */
    public function migrate(string $sourceBusinessAccountId, string ...$flowNames): FlowMigration
    {
        Guard::count($flowNames, 0, Flows::MAX_FLOWS_PER_MIGRATION, 'flow names');

        $migrated = [];

        foreach ($flowNames as $name) {
            $migrated[$name] = $this->create($name, [FlowCategory::Other])->id;
        }

        return new FlowMigration($migrated, [], []);
    }

    /**
     * Moves a flow to a status, as Meta's endpoint monitoring would with BLOCKED or THROTTLED.
     */
    public function setStatus(string $flowId, FlowStatus $status): void
    {
        $this->find($flowId);
        $this->flows[$flowId]['status'] = $status;
    }

    /**
     * @return array{name: string, status: FlowStatus, categories: list<string>, json: ?string, endpoint: ?string}
     */
    private function find(string $flowId): array
    {
        return $this->flows[$flowId] ?? throw FakeErrors::unknownObject($flowId);
    }

    /**
     * @param  list<FlowCategory>  $categories
     * @return list<string>
     */
    private function categoryValues(array $categories): array
    {
        if ($categories === []) {
            throw InvalidRequest::invalid('flow categories', 'need at least one category');
        }

        return array_map(static fn (FlowCategory $category): string => $category->value, $categories);
    }

    /**
     * Editing a published flow returns it to draft, as Meta does.
     */
    /**
     * The flow as an edit leaves it: back in draft. Deprecated flows can't be edited.
     *
     * @return array{name: string, status: FlowStatus, categories: list<string>, json: ?string, endpoint: ?string}
     */
    private function editable(string $flowId): array
    {
        $flow = $this->find($flowId);

        if ($flow['status'] === FlowStatus::Deprecated) {
            throw FakeErrors::invalidParameter("Deprecated flows can't be edited: cannot update flow {$flowId}.");
        }

        return ['status' => FlowStatus::Draft] + $flow;
    }

    private function draft(string $flowId, string $action): void
    {
        if ($this->find($flowId)['status'] !== FlowStatus::Draft) {
            throw FakeErrors::invalidParameter("Only draft flows can be changed: cannot {$action} flow {$flowId}.");
        }
    }
}

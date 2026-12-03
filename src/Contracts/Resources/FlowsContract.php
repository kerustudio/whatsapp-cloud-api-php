<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use JsonSerializable;
use KeruStudio\WhatsAppCloudApi\Flows\FlowCategory;
use KeruStudio\WhatsAppCloudApi\Responses\Flows\FlowAsset;
use KeruStudio\WhatsAppCloudApi\Responses\Flows\FlowCreation;
use KeruStudio\WhatsAppCloudApi\Responses\Flows\FlowInfo;
use KeruStudio\WhatsAppCloudApi\Responses\Flows\FlowMigration;
use KeruStudio\WhatsAppCloudApi\Responses\Flows\FlowPreview;
use KeruStudio\WhatsAppCloudApi\Responses\Flows\FlowValidationError;
use KeruStudio\WhatsAppCloudApi\Responses\Page;

interface FlowsContract
{
    /**
     * @return Page<FlowInfo>
     */
    public function list(?int $limit = null, ?string $after = null, ?string $before = null): Page;

    public function retrieve(string $flowId, ?string $healthForPhoneNumberId = null): FlowInfo;

    /**
     * @param  list<FlowCategory>  $categories  at least one
     * @param  string|array<string, mixed>|JsonSerializable|null  $flowJson
     */
    public function create(string $name, array $categories, string|array|JsonSerializable|null $flowJson = null, bool $publish = false, ?string $cloneFlowId = null, ?string $endpointUri = null): FlowCreation;

    /**
     * @param  list<FlowCategory>|null  $categories  at least one when given
     */
    public function update(string $flowId, ?string $name = null, ?array $categories = null, ?string $endpointUri = null, ?string $applicationId = null): void;

    /**
     * @param  string|array<string, mixed>|JsonSerializable  $flowJson
     * @return list<FlowValidationError>
     */
    public function updateJson(string $flowId, string|array|JsonSerializable $flowJson): array;

    public function preview(string $flowId, bool $invalidate = false): FlowPreview;

    /**
     * @return Page<FlowAsset>
     */
    public function assets(string $flowId): Page;

    public function publish(string $flowId): void;

    public function deprecate(string $flowId): void;

    public function delete(string $flowId): void;

    public function migrate(string $sourceBusinessAccountId, string ...$flowNames): FlowMigration;
}

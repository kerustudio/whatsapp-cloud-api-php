<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Flows;

use KeruStudio\WhatsAppCloudApi\Flows\FlowCategory;
use KeruStudio\WhatsAppCloudApi\Flows\FlowStatus;
use KeruStudio\WhatsAppCloudApi\Responses\Health\HealthStatus;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A flow as Meta stores it. Status and categories stay as sent, since Meta adds values.
 */
final readonly class FlowInfo
{
    /**
     * Fields requested when listing flows.
     */
    public const LIST_FIELDS = 'id,name,status,categories,validation_errors';

    /**
     * Fields requested for one flow. The preview is left out: asking for it creates a link.
     */
    public const FIELDS = 'id,name,status,categories,validation_errors,json_version,data_api_version,endpoint_uri,health_status';

    /**
     * @param  list<string>  $categoryValues
     * @param  list<FlowValidationError>  $validationErrors
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $id,
        public ?string $name,
        public ?string $statusValue,
        public array $categoryValues,
        public array $validationErrors,
        public ?string $jsonVersion,
        public ?string $dataApiVersion,
        public ?string $endpointUri,
        public ?HealthStatus $healthStatus,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $id = Data::string($data, 'id');

        if ($id === null) {
            return null;
        }

        $categories = $data['categories'] ?? [];
        $health = Data::object($data, 'health_status');

        return new self(
            $id,
            Data::string($data, 'name'),
            Data::string($data, 'status'),
            is_array($categories) ? array_values(array_filter($categories, is_string(...))) : [],
            FlowValidationError::listFrom($data),
            Data::string($data, 'json_version'),
            Data::string($data, 'data_api_version'),
            Data::string($data, 'endpoint_uri'),
            $health === [] ? null : HealthStatus::from($health),
            $data,
        );
    }

    public function status(): ?FlowStatus
    {
        return FlowStatus::tryFrom($this->statusValue ?? '');
    }

    /**
     * The categories this package knows; see {@see $categoryValues} for all of them.
     *
     * @return list<FlowCategory>
     */
    public function categories(): array
    {
        return array_values(array_filter(array_map(FlowCategory::tryFrom(...), $this->categoryValues)));
    }

    public function isValid(): bool
    {
        return $this->validationErrors === [];
    }
}

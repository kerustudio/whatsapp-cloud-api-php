<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Flows;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The flows copied to the destination account, by name, and those that could not be, such
 * as when a flow with the same name exists there.
 */
final readonly class FlowMigration
{
    /**
     * @param  array<string, string>  $migrated  new flow IDs by source flow name
     * @param  array<string, string>  $failed  error messages by source flow name
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public array $migrated,
        public array $failed,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $migrated = [];
        $failed = [];

        foreach (Data::objects($data, 'migrated_flows') as $flow) {
            $name = Data::string($flow, 'source_name');
            $id = Data::string($flow, 'migrated_id');

            if ($name !== null && $id !== null) {
                $migrated[$name] = $id;
            }
        }

        foreach (Data::objects($data, 'failed_flows') as $flow) {
            $name = Data::string($flow, 'source_name');

            if ($name !== null) {
                $failed[$name] = Data::string($flow, 'error_message') ?? 'Unknown error';
            }
        }

        return new self($migrated, $failed, $data);
    }

    public function isComplete(): bool
    {
        return $this->failed === [];
    }
}

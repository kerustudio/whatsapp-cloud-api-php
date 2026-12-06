<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Templates;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The templates a batch archive, unarchive or migration succeeded for, and the reason for
 * each that failed, by template ID.
 */
final readonly class TemplateBatchResult
{
    /**
     * @param  list<string>  $succeeded
     * @param  array<string, string>  $failed
     */
    public function __construct(
        public array $succeeded,
        public array $failed,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data, string $succeededKey): self
    {
        $failed = [];
        $failures = $data['failed_templates'] ?? null;

        foreach (is_array($failures) ? $failures : [] as $templateId => $reason) {
            if (is_string($reason)) {
                $failed[(string) $templateId] = $reason;
            }
        }

        return new self(Data::strings($data, $succeededKey), $failed);
    }

    public function hasFailures(): bool
    {
        return $this->failed !== [];
    }
}

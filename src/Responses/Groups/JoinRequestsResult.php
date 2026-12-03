<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Groups;

use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The outcome of approving or rejecting join requests: some may fail while others succeed.
 */
final readonly class JoinRequestsResult
{
    /**
     * @param  list<string>  $succeeded
     * @param  array<string, list<ReportedError>>  $failed  errors by join request ID
     * @param  list<ReportedError>  $errors
     */
    public function __construct(
        public array $succeeded,
        public array $failed,
        public array $errors,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  string  $succeededKey  `approved_join_requests` or `rejected_join_requests`
     */
    public static function from(array $data, string $succeededKey): self
    {
        $succeeded = $data[$succeededKey] ?? [];
        $failed = [];

        foreach (Data::objects($data, 'failed_join_requests') as $failure) {
            $id = Data::string($failure, 'join_request_id');

            if ($id !== null) {
                $failed[$id] = ReportedError::listFrom($failure);
            }
        }

        return new self(
            is_array($succeeded) ? array_values(array_filter($succeeded, is_string(...))) : [],
            $failed,
            ReportedError::listFrom($data),
        );
    }

    public function isComplete(): bool
    {
        return $this->failed === [] && $this->errors === [];
    }
}

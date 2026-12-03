<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Flows;

use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The new flow's ID and any problems in the Flow JSON it was created with. A flow with
 * validation errors is still created, as a draft.
 */
final readonly class FlowCreation
{
    /**
     * @param  list<FlowValidationError>  $validationErrors
     */
    public function __construct(
        public string $id,
        public array $validationErrors,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws UnexpectedResponse when Meta's answer has no flow ID
     */
    public static function from(array $data): self
    {
        return new self(
            Data::string($data, 'id') ?? throw UnexpectedResponse::missing('flow ID', $data),
            FlowValidationError::listFrom($data),
        );
    }

    public function isValid(): bool
    {
        return $this->validationErrors === [];
    }
}

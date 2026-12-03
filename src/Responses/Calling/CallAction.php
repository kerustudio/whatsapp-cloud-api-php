<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Calling;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * Something the business may do towards the user now, and the limits on it.
 */
final readonly class CallAction
{
    public const SEND_CALL_PERMISSION_REQUEST = 'send_call_permission_request';

    public const START_CALL = 'start_call';

    /**
     * @param  list<CallLimit>  $limits
     */
    public function __construct(
        public ?string $name,
        public bool $isAllowed,
        public array $limits,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::string($data, 'action_name'),
            Data::bool($data, 'can_perform_action'),
            array_map(CallLimit::from(...), Data::objects($data, 'limits')),
        );
    }
}

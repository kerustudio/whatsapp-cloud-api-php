<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Calling;

use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A call the business placed. The user's answer arrives in its connect webhook.
 */
final readonly class CallStarted
{
    public function __construct(public string $id) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $calls = Data::objects($data, 'calls');

        return new self(($calls === [] ? null : Data::string($calls[0], 'id')) ?? throw UnexpectedResponse::missing('call ID', $data));
    }
}

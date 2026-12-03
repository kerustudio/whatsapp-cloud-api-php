<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Transporters;

use Psr\Http\Message\StreamInterface;

final readonly class StreamedResponse
{
    public function __construct(
        public StreamInterface $body,
        public ?string $contentType,
    ) {}
}

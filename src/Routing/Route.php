<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Routing;

use Closure;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * @internal
 */
final readonly class Route
{
    /**
     * @param  Closure(Update, array<string, string>): mixed  $handler
     */
    public function __construct(
        public Filter $filter,
        public Closure $handler,
    ) {}
}

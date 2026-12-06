<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Routing;

use Closure;

/**
 * @internal
 */
final readonly class Route
{
    /**
     * @param  Closure  $handler  called with the update and the filter's captures
     */
    public function __construct(
        public Filter $filter,
        public Closure $handler,
    ) {}
}

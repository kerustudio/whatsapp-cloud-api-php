<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns;

use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;

/**
 * @internal
 */
trait CanBeHidden
{
    /**
     * Shows the component only when true, such as `Expression::form('wants_delivery')`.
     */
    public function visible(bool|Expression $visible): self
    {
        return $this->with('visible', $visible);
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns;

use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;

/**
 * @internal
 */
trait CanBeRequired
{
    public function required(bool|Expression $required = true): self
    {
        return $this->with('required', $required);
    }
}

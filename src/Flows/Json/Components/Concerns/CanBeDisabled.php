<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns;

use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;

/**
 * @internal
 */
trait CanBeDisabled
{
    public function enabled(bool|Expression $enabled): self
    {
        return $this->with('enabled', $enabled);
    }
}

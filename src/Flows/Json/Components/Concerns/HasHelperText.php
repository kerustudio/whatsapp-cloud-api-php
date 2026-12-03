<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns;

use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Value;

/**
 * @internal
 */
trait HasHelperText
{
    /**
     * A hint under the input, up to 80 characters.
     */
    public function helperText(string|Expression $text): self
    {
        return $this->with('helper-text', Value::text($text, 80, 'helper text'));
    }
}

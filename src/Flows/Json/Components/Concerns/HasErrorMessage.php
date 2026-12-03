<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns;

use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Value;

/**
 * @internal
 */
trait HasErrorMessage
{
    /**
     * An error to show on the input, such as one your endpoint found.
     */
    public function errorMessage(string|Expression $message): self
    {
        return $this->with('error-message', Value::filled($message, 'error message'));
    }
}

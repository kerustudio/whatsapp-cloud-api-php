<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive\Concerns;

use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

trait HasFooter
{
    public function footer(string $footer): static
    {
        $message = clone $this;
        $message->footer = Assert::text($footer, 60, 'footer text');

        return $message;
    }
}

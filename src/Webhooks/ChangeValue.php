<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

/**
 * The parsed value of a webhook change for one or more subscription fields.
 */
interface ChangeValue
{
    /**
     * @param  array<string, mixed>  $value
     */
    public static function from(array $value): self;
}

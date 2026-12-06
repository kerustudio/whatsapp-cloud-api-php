<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use DateTimeImmutable;

/**
 * The parsed value of a webhook change for one or more subscription fields.
 */
interface ChangeValue
{
    /**
     * @param  array<string, mixed>  $value
     * @param  DateTimeImmutable|null  $at  the webhook entry's time, for values without times of their own
     */
    public static function from(array $value, ?DateTimeImmutable $at = null): self;
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use Closure;
use KeruStudio\WhatsAppCloudApi\Calling\CallSettings;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\CallSettingsContract;
use PHPUnit\Framework\Assert;

/**
 * Keeps the settings as Meta does: each update changes what it sets, and the rest stays.
 */
final class CallSettingsFake implements CallSettingsContract
{
    /** @var array<string, mixed> */
    private array $calling = [];

    /** @var list<CallSettings> */
    private array $updates = [];

    public function retrieve(bool $withSipPassword = false): CallSettings
    {
        return CallSettings::from($this->calling);
    }

    public function update(CallSettings $settings): void
    {
        $this->calling = [...$this->calling, ...$settings->toArray()];
        $this->updates[] = $settings;
    }

    /**
     * @param  (Closure(CallSettings): bool)|null  $callback
     */
    public function assertUpdated(?Closure $callback = null): void
    {
        $matching = array_filter($this->updates, static fn (CallSettings $settings): bool => ! $callback instanceof Closure || $callback($settings));

        Assert::assertNotEmpty($matching, 'The call settings were not updated'.($callback instanceof Closure ? ' as expected.' : '.'));
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\CommerceSettingsContract;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\CommerceSettingsInfo;

/**
 * Keeps the settings in memory, starting from Meta's defaults: cart enabled, catalog hidden.
 */
final class CommerceSettingsFake implements CommerceSettingsContract
{
    private bool $cartEnabled = true;

    private bool $catalogVisible = false;

    public function retrieve(): CommerceSettingsInfo
    {
        return new CommerceSettingsInfo($this->cartEnabled, $this->catalogVisible);
    }

    public function setCartEnabled(bool $enabled): void
    {
        $this->cartEnabled = $enabled;
    }

    public function setCatalogVisible(bool $visible): void
    {
        $this->catalogVisible = $visible;
    }
}

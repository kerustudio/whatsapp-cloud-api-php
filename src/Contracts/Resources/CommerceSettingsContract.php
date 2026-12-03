<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\CommerceSettingsInfo;

interface CommerceSettingsContract
{
    public function retrieve(): CommerceSettingsInfo;

    public function setCartEnabled(bool $enabled): void;

    public function setCatalogVisible(bool $visible): void;
}

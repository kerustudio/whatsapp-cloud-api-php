<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\QrCodes\QrImageFormat;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\QrCodes\QrCode;

interface QrCodesContract
{
    public function create(string $prefilledMessage, ?QrImageFormat $image = null): QrCode;

    public function update(string $code, string $prefilledMessage): QrCode;

    public function retrieve(string $code, ?QrImageFormat $image = null): QrCode;

    /**
     * @return Page<QrCode>
     */
    public function list(?QrImageFormat $image = null, ?int $limit = null, ?string $after = null, ?string $before = null): Page;

    public function delete(string $code): void;
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Media\MediaFile;

interface UploadsContract
{
    public function upload(MediaFile $file): string;

    public function start(MediaFile $file): string;

    public function transfer(string $sessionId, MediaFile $file, int $offset = 0): string;

    public function offset(string $sessionId): int;

    public function resume(string $sessionId, MediaFile $file): string;
}

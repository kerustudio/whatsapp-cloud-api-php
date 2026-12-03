<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Media\Media;
use KeruStudio\WhatsAppCloudApi\Media\MediaFile;
use KeruStudio\WhatsAppCloudApi\Responses\Media\DownloadedMedia;
use KeruStudio\WhatsAppCloudApi\Responses\Media\MediaInfo;

interface MediaContract
{
    /**
     * Uploads a file and returns it ready to send. Uploaded media is kept for 30 days.
     */
    public function upload(MediaFile $file): Media;

    /**
     * Looks up a media ID, from an upload or a webhook, for its short-lived download URL.
     */
    public function retrieve(string $mediaId): MediaInfo;

    public function delete(string $mediaId): void;

    /**
     * Downloads media by ID, by the info from {@see retrieve()}, or by a Meta media URL.
     */
    public function download(MediaInfo|string $media): DownloadedMedia;
}

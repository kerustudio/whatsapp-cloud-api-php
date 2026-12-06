<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Media\Media;
use KeruStudio\WhatsAppCloudApi\Media\MediaFile;
use KeruStudio\WhatsAppCloudApi\Responses\Media\DownloadedMedia;
use KeruStudio\WhatsAppCloudApi\Responses\Media\MediaInfo;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\ReceivedMedia;

interface MediaContract
{
    /**
     * Uploads a file and returns it ready to send. Uploaded media is kept for 30 days.
     */
    public function upload(MediaFile $file): Media;

    /**
     * Uploads a voicemail announcement and returns its media ID.
     */
    public function uploadVoicemailAnnouncement(MediaFile $file, ?string $description = null): string;

    /**
     * Looks up a media ID, from an upload or a webhook, for its short-lived download URL.
     */
    public function retrieve(string $mediaId): MediaInfo;

    public function delete(string $mediaId): void;

    /**
     * Downloads media by ID, by the info from {@see retrieve()}, by a Meta media URL, or as
     * a webhook gave it.
     */
    public function download(MediaInfo|ReceivedMedia|string $media): DownloadedMedia;
}

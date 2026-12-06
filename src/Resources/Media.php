<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\MediaContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMedia;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Exceptions\UntrustedMediaUrl;
use KeruStudio\WhatsAppCloudApi\Media\Media as MediaReference;
use KeruStudio\WhatsAppCloudApi\Media\MediaFile;
use KeruStudio\WhatsAppCloudApi\Responses\Media\DownloadedMedia;
use KeruStudio\WhatsAppCloudApi\Responses\Media\MediaInfo;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Transporters\Multipart;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\ReceivedMedia;

/**
 * Media uploaded to or received by the phone number: upload, lookup, deletion and download.
 * Downloads come only from the hosts Meta serves media from, so the access token is never
 * sent anywhere else.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/business-phone-numbers/media
 */
final readonly class Media implements MediaContract
{
    private const VOICEMAIL_ANNOUNCEMENT = 'call_voicemail_announcement';

    private const TRUSTED_HOSTS = ['fbsbx.com', 'facebook.com', 'fbcdn.net', 'whatsapp.net'];

    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
    ) {}

    public function upload(MediaFile $file): MediaReference
    {
        $multipart = new Multipart(
            ['messaging_product' => 'whatsapp', 'type' => $file->mimeType],
            ['file' => $file],
        );

        $data = $this->transporter->request(Payload::upload($this->phoneNumberId.'/media', $multipart));
        $id = $data['id'] ?? null;

        return MediaReference::id(is_string($id) ? $id : throw UnexpectedResponse::missing('media ID', $data));
    }

    /**
     * Uploads a voicemail announcement: Ogg Opus audio under 60 seconds, which can't be sent as
     * a message.
     */
    public function uploadVoicemailAnnouncement(MediaFile $file, ?string $description = null): string
    {
        if (! str_starts_with($file->mimeType, 'audio/ogg')) {
            throw InvalidMedia::voicemailAnnouncement($file->mimeType);
        }

        $fields = ['messaging_product' => 'whatsapp', 'type' => $file->mimeType, 'use_case' => self::VOICEMAIL_ANNOUNCEMENT];

        if ($description !== null) {
            $fields['description'] = $description;
        }

        $data = $this->transporter->request(Payload::upload($this->phoneNumberId.'/media', new Multipart($fields, ['file' => $file])));

        return Data::string($data, 'id') ?? throw UnexpectedResponse::missing('media ID', $data);
    }

    public function retrieve(string $mediaId): MediaInfo
    {
        return MediaInfo::from($this->transporter->request(Payload::get($mediaId, $this->scope())));
    }

    public function delete(string $mediaId): void
    {
        $this->transporter->request(Payload::delete($mediaId, $this->scope()));
    }

    public function download(MediaInfo|ReceivedMedia|string $media): DownloadedMedia
    {
        if ($media instanceof ReceivedMedia) {
            $media = $media->reference();
        }

        if (is_string($media) && ! str_contains($media, '://')) {
            $media = $this->retrieve($media);
        }

        $url = $media instanceof MediaInfo ? $media->url : $media;

        if (! $this->isTrusted($url)) {
            throw UntrustedMediaUrl::for($url);
        }

        $response = $this->transporter->stream($url);

        return new DownloadedMedia(
            $response->body,
            $media instanceof MediaInfo ? $media->mimeType ?? $response->contentType : $response->contentType,
            $media instanceof MediaInfo ? $media->sha256 : null,
        );
    }

    /**
     * Restricts lookups to media of this phone number, as Meta allows.
     *
     * @return array{phone_number_id: string}
     */
    private function scope(): array
    {
        return ['phone_number_id' => $this->phoneNumberId];
    }

    private function isTrusted(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! is_string($host)) {
            return false;
        }

        foreach (self::TRUSTED_HOSTS as $trusted) {
            if ($host === $trusted || str_ends_with($host, '.'.$trusted)) {
                return true;
            }
        }

        return false;
    }
}

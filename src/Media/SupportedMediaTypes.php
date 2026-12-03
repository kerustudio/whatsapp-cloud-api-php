<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Media;

/**
 * The file types the Cloud API accepts, as listed in Meta's supported media types.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/business-phone-numbers/media#supported-media-types
 */
final class SupportedMediaTypes
{
    /** @var array<string, string> */
    private const EXTENSIONS = [
        'aac' => 'audio/aac',
        'amr' => 'audio/amr',
        'mp3' => 'audio/mpeg',
        'm4a' => 'audio/mp4',
        'ogg' => 'audio/ogg',
        'txt' => 'text/plain',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'pdf' => 'application/pdf',
        'jpeg' => 'image/jpeg',
        'jpg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        '3gp' => 'video/3gpp',
        'mp4' => 'video/mp4',
    ];

    public static function forFilename(string $filename): ?string
    {
        return self::EXTENSIONS[strtolower(pathinfo($filename, PATHINFO_EXTENSION))] ?? null;
    }

    public static function isSupported(string $mimeType): bool
    {
        return in_array(strtolower($mimeType), self::EXTENSIONS, true);
    }
}

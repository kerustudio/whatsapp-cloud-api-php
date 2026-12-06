<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

use InvalidArgumentException;

final class InvalidMedia extends InvalidArgumentException implements WhatsAppException
{
    public static function unreadable(string $path): self
    {
        return new self("[{$path}] is not a readable file.");
    }

    public static function unknownType(string $filename): self
    {
        return new self("The media type of [{$filename}] can't be told from its extension. Pass its MIME type.");
    }

    public static function unsupportedType(string $mimeType): self
    {
        return new self("WhatsApp doesn't accept [{$mimeType}] files. See Meta's supported media types.");
    }

    /**
     * @param  list<string>  $supported
     */
    public static function notResumable(string $mimeType, array $supported): self
    {
        return new self('The Resumable Upload API takes '.implode(', ', $supported)." files, not [{$mimeType}].");
    }

    public static function groupPicture(string $mimeType): self
    {
        return new self("A group picture must be a JPEG, not [{$mimeType}].");
    }

    public static function voicemailAnnouncement(string $mimeType): self
    {
        return new self("A voicemail announcement must be Ogg Opus audio, not [{$mimeType}].");
    }
}

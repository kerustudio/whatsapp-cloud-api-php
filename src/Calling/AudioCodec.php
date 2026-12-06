<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

/**
 * G.711 codecs, A-law and µ-law, offered besides Opus.
 */
enum AudioCodec: string
{
    case Pcma = 'PCMA';
    case Pcmu = 'PCMU';
}

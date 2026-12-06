<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

enum SrtpKeyExchange: string
{
    case Dtls = 'DTLS';
    case Sdes = 'SDES';
}

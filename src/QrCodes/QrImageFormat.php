<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\QrCodes;

/**
 * The image format Meta renders a QR code in.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/qr-codes
 */
enum QrImageFormat: string
{
    case Png = 'PNG';
    case Svg = 'SVG';
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments\Methods;

/**
 * How WhatsApp presents a Pix code. By default the user copies the code into their bank app.
 * With app switch, the user picks their bank and WhatsApp opens its app with the payment
 * filled in. WhatsApp then marks the order paid once the bank completes the payment.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-br/offsite-pix
 */
enum PixFlow: string
{
    case CopyPaste = 'COPYPASTE';
    case AppSwitch = 'APPSWITCH';
}

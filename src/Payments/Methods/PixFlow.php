<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments\Methods;

/**
 * How WhatsApp presents a Pix code.
 */
enum PixFlow: string
{
    /** The default, where the user copies the code into their bank app. */
    case CopyPaste = 'COPYPASTE';

    /**
     * The user picks their bank and WhatsApp opens its app with the payment filled in.
     * WhatsApp marks the order paid once the bank completes the payment.
     */
    case AppSwitch = 'APPSWITCH';
}

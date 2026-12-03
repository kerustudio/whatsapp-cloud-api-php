<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments\Methods;

/**
 * A UPI app to list first when the user picks how to pay.
 */
enum UpiApp: string
{
    case GooglePay = 'gpay';
    case PhonePe = 'phonepe';
    case Paytm = 'paytm';
    case Bhim = 'bhim';
    case AmazonPay = 'amazonpay';
    case Cred = 'cred';
    case Mobikwik = 'mobikwik';
}

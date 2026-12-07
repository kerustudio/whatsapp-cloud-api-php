<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Partners;

/**
 * A currency Meta invoices a customer's business in, once a Solution Partner's line of credit
 * is shared with it.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/share-and-revoke-credit-lines
 */
enum InvoiceCurrency: string
{
    case Aud = 'AUD';
    case Eur = 'EUR';
    case Gbp = 'GBP';
    case Idr = 'IDR';
    case Inr = 'INR';
    case Usd = 'USD';
}

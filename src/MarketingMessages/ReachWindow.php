<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\MarketingMessages;

/**
 * How many past days of sends a reach estimate is based on.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/marketing-messages/pricing#estimate-reach-and-costs
 */
enum ReachWindow: string
{
    case Day = 'L1D';
    case Week = 'L7D';
    case TwoWeeks = 'L14D';
    case FourWeeks = 'L28D';
}

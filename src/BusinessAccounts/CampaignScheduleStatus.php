<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\BusinessAccounts;

/**
 * The delivery status of a scheduled template campaign.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/whatsapp-business-account/schedules-api
 */
enum CampaignScheduleStatus: string
{
    case Scheduled = 'SCHEDULED';
    case Sending = 'SENDING';
    case Completed = 'COMPLETED';
    case Failed = 'FAILED';
}

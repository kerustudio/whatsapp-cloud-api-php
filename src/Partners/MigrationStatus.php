<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Partners;

/**
 * The progress of a business account's migration onto or off a multi-partner solution.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/whatsapp-business-account-migration-intent/migration-intent-details-api
 */
enum MigrationStatus: string
{
    case Initiated = 'INITIATED';
    case Accepted = 'ACCEPTED';
    case Rejected = 'REJECTED';
    case InProgress = 'IN_PROGRESS';
    case ReadyToComplete = 'READY_TO_COMPLETE';
    case Completed = 'COMPLETED';
    case Failed = 'FAILED';
    case FailedToComplete = 'FAILED_TO_COMPLETE';
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

/**
 * How a call ended. Unanswered calls are completed, without a start, end or duration.
 */
enum CallOutcome: string
{
    case Completed = 'COMPLETED';
    case Failed = 'FAILED';
}

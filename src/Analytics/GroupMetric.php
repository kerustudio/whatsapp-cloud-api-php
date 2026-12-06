<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Analytics;

/**
 * The figures group analytics can return: messages the business sent, their deliveries and
 * reads by participants, and participants who joined or left.
 */
enum GroupMetric: string
{
    case Sent = 'SENT';
    case Delivered = 'DELIVERED';
    case Read = 'READ';
    case ParticipantsJoined = 'PARTICIPANTS_JOINED';
    case ParticipantsLeft = 'PARTICIPANTS_LEFT';
}

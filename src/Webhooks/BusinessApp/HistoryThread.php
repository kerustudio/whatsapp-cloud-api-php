<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\BusinessApp;

use KeruStudio\WhatsAppCloudApi\Identity\User;

/**
 * A chat with one WhatsApp user, as synchronized from the WhatsApp Business app.
 */
final readonly class HistoryThread
{
    /**
     * @param  list<HistoryMessage>  $messages
     */
    public function __construct(
        public ?User $user,
        public array $messages,
    ) {}
}

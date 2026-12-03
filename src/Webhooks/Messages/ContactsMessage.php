<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

final class ContactsMessage extends IncomingMessage
{
    /**
     * @param  list<ReceivedContact>  $contacts
     */
    public function __construct(Envelope $envelope, public readonly array $contacts)
    {
        parent::__construct($envelope);
    }
}

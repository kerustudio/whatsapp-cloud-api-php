<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;

/**
 * A message the Cloud API couldn't deliver to you, such as a type it doesn't support.
 */
final class UnsupportedMessage extends IncomingMessage
{
    /**
     * @param  list<ReportedError>  $errors
     */
    public function __construct(Envelope $envelope, public readonly ?string $unsupportedType, public readonly array $errors)
    {
        parent::__construct($envelope);
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

use DateTimeImmutable;

/**
 * A user's call permission decision: an answer to your request, a choice made on your
 * profile, a callback permission from calling you, or a revocation after 4 unanswered
 * calls. No webhook marks a temporary permission expiring.
 */
final class CallPermissionReply extends IncomingMessage
{
    public const ACCEPT = 'accept';

    public const REJECT = 'reject';

    public const SOURCE_USER_ACTION = 'user_action';

    public const SOURCE_AUTOMATIC = 'automatic';

    public function __construct(
        Envelope $envelope,
        public readonly ?string $response,
        public readonly bool $isPermanent,
        public readonly ?DateTimeImmutable $expiresAt,
        public readonly ?string $responseSource,
    ) {
        parent::__construct($envelope);
    }

    public function isAccepted(): bool
    {
        return $this->response === self::ACCEPT;
    }

    /**
     * Whether WhatsApp decided rather than the user: a callback permission or a revocation.
     */
    public function isAutomatic(): bool
    {
        return $this->responseSource === self::SOURCE_AUTOMATIC;
    }
}

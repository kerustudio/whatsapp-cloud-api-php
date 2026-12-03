<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * The phone number may send fewer messages because earlier ones were blocked or flagged as spam (131048).
 */
final class SpamRateLimitReached extends GraphException {}

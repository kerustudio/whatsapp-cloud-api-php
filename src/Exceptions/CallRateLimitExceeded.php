<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * Too many concurrent calls (138002), or too many calls in a short time (138005).
 */
final class CallRateLimitExceeded extends GraphException implements Retryable {}

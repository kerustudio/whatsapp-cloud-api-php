<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * Too many messages to the same recipient in a short time (131056). Wait before retrying.
 */
final class PairRateLimitExceeded extends GraphException implements Retryable {}

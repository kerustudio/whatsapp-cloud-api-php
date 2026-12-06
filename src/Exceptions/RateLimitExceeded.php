<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * The WhatsApp Business Account has reached its API rate limit (80007).
 */
final class RateLimitExceeded extends GraphException implements Retryable {}

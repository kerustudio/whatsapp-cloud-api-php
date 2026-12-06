<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * The Meta app has reached its API call rate limit (4).
 */
final class AppRateLimitExceeded extends GraphException implements Retryable {}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * The Meta app has reached its API call rate limit (4). Retry later, or make fewer calls.
 */
final class AppRateLimitExceeded extends GraphException implements Retryable {}

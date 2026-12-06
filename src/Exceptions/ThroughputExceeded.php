<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * Cloud API message throughput has been reached (130429). Retry with backoff.
 */
final class ThroughputExceeded extends GraphException implements Retryable {}

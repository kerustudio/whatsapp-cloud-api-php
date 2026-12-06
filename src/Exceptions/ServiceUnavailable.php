<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * Meta's service is temporarily down or overloaded (2, 131016, 133004). Check the WhatsApp
 * Business Platform status page, then retry.
 */
final class ServiceUnavailable extends GraphException implements Retryable {}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * An error the same request may get past when sent again later, with backoff: a rate limit,
 * a temporary outage or a network failure. A send that timed out may already have reached
 * Meta, so retrying it can deliver the message twice.
 */
interface Retryable extends WhatsAppException {}

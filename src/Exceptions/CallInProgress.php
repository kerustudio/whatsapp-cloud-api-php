<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * A call with the user is already in progress (138003).
 */
final class CallInProgress extends GraphException implements Retryable {}

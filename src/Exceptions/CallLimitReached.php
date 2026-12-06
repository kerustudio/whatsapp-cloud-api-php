<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * The number reached its limit of business-initiated calls in 24 hours (138012, 138037).
 */
final class CallLimitReached extends GraphException {}

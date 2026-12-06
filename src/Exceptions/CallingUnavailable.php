<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * Calling isn't available on the number: not enabled, paused, not allowed or not eligible
 * (138000, 138013, 138014, 138015, 138018, 138039).
 */
final class CallingUnavailable extends GraphException {}

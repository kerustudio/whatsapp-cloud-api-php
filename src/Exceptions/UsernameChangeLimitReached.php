<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * The number changed its username too often: 2 times in 14 days (130429, subcode 2655131).
 */
final class UsernameChangeLimitReached extends GraphException {}

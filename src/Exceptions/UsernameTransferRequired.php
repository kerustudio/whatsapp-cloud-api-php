<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * The username is used by another number in your portfolio; set it with a transfer (147005).
 */
final class UsernameTransferRequired extends GraphException {}

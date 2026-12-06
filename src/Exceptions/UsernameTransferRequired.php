<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * The username is used by another number in your portfolio (147005). It moves only by a
 * transfer.
 */
final class UsernameTransferRequired extends GraphException {}

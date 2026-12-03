<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * The message couldn't be delivered, for example because the recipient isn't on WhatsApp (131026).
 */
final class RecipientUnreachable extends GraphException {}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * This message can't be sent to a business-scoped user ID (131062), such as an authentication template.
 */
final class BsuidRecipientNotSupported extends GraphException {}

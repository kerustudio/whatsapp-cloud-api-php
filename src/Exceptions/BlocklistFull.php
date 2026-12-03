<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * The blocklist holds its maximum of 64,000 users (139101). Unblock someone first.
 */
final class BlocklistFull extends GraphException {}

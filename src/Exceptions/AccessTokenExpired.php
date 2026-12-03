<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * The access token has expired or was revoked (190).
 */
final class AccessTokenExpired extends GraphException {}

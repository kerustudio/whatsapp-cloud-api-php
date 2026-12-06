<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * The user was asked for call permission as often as allowed for now (138009).
 */
final class CallPermissionRequestLimitReached extends GraphException {}

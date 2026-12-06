<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * The call couldn't connect (138004), or its answer wasn't applied in time (138007).
 */
final class CallConnectionFailed extends GraphException implements Retryable {}

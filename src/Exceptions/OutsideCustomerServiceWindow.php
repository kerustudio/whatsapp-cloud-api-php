<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * More than 24 hours passed since the user last wrote (131047). Send a template instead.
 */
final class OutsideCustomerServiceWindow extends GraphException {}

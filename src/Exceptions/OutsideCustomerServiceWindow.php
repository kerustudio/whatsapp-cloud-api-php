<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * More than 24 hours passed since the user last wrote (131047). Only templates can be sent
 * outside the customer service window.
 */
final class OutsideCustomerServiceWindow extends GraphException {}

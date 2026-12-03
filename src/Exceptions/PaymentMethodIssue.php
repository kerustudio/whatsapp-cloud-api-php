<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * There is a problem with the account's payment method (131042). Check billing in Business Settings.
 */
final class PaymentMethodIssue extends GraphException {}

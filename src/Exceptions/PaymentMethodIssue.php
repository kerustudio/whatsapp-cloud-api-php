<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * There is a problem with the account's payment method in Business Settings (131042).
 */
final class PaymentMethodIssue extends GraphException {}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * Meta held the marketing message back to keep engagement healthy (131049). Retrying later doesn't guarantee delivery.
 */
final class MarketingMessageNotDelivered extends GraphException {}

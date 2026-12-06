<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates;

/**
 * The days before now that a template comparison looks back over, the only windows Meta
 * allows.
 */
enum ComparisonWindow: int
{
    case Week = 7;
    case Month = 30;
    case TwoMonths = 60;
    case Quarter = 90;

    public function seconds(): int
    {
        return $this->value * 86400;
    }
}

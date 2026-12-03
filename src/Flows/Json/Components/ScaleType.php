<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components;

/**
 * How an image fills its box: `Cover` clips it, `Contain` fits it whole (the default).
 */
enum ScaleType: string
{
    case Cover = 'cover';
    case Contain = 'contain';
}

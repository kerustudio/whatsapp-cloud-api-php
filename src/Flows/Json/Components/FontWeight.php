<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components;

/**
 * How text components weigh their text.
 */
enum FontWeight: string
{
    case Bold = 'bold';
    case Italic = 'italic';
    case BoldItalic = 'bold_italic';
    case Normal = 'normal';
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates;

/**
 * How a template's variables are written: `{{first_name}}` or `{{1}}`.
 */
enum ParameterFormat: string
{
    case Named = 'NAMED';
    case Positional = 'POSITIONAL';
}

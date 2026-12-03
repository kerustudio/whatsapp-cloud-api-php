<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates;

enum TemplateCategory: string
{
    case Authentication = 'AUTHENTICATION';
    case Marketing = 'MARKETING';
    case Utility = 'UTILITY';

    /**
     * Templates Meta categorised as free of charge. Read only: not a category to create with.
     */
    case FreeService = 'FREE_SERVICE';
}

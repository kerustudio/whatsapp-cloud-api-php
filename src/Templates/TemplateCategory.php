<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates;

/**
 * A template's category, which sets its pricing and what it may say. `FREE_SERVICE` marks
 * templates Meta categorised as free of charge, and can't be chosen when creating one.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/template-categorization
 */
enum TemplateCategory: string
{
    case Authentication = 'AUTHENTICATION';
    case Marketing = 'MARKETING';
    case Utility = 'UTILITY';
    case FreeService = 'FREE_SERVICE';
}

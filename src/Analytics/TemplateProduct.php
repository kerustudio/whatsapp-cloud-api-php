<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Analytics;

/**
 * The API whose template sends are counted: Cloud API, or the Marketing Messages API.
 */
enum TemplateProduct: string
{
    case CloudApi = 'CLOUD_API';
    case MarketingMessages = 'MARKETING_MESSAGES_LITE_API';
}

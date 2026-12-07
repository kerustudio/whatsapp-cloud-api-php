<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Partners;

/**
 * A permission a user or partner app has on a WhatsApp Business Account. `MANAGE` gives
 * admin access. Solution partners without the `MESSAGING` permission are given the granular
 * tasks instead.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/manage-system-users
 */
enum Task: string
{
    case Manage = 'MANAGE';
    case Develop = 'DEVELOP';
    case ManageTemplates = 'MANAGE_TEMPLATES';
    case ManagePhone = 'MANAGE_PHONE';
    case ViewCost = 'VIEW_COST';
    case ManageExtensions = 'MANAGE_EXTENSIONS';
    case ViewPhoneAssets = 'VIEW_PHONE_ASSETS';
    case ManagePhoneAssets = 'MANAGE_PHONE_ASSETS';
    case ViewTemplates = 'VIEW_TEMPLATES';
    case ViewInsights = 'VIEW_INSIGHTS';
    case ManageUsers = 'MANAGE_USERS';
    case ManageBilling = 'MANAGE_BILLING';
    case Messaging = 'MESSAGING';
}

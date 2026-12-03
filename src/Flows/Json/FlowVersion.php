<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json;

/**
 * The Flow JSON versions this builder writes: those Meta accepts for publishing that have
 * nested expressions, `update_data` and `open_url`.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/flows/changelogs
 */
enum FlowVersion: string
{
    case V6_0 = '6.0';
    case V6_1 = '6.1';
    case V6_2 = '6.2';
    case V6_3 = '6.3';
    case V7_0 = '7.0';
    case V7_1 = '7.1';
    case V7_2 = '7.2';
    case V7_3 = '7.3';

    /**
     * The version Meta recommends.
     */
    public static function latest(): self
    {
        return self::V7_3;
    }

    public function isAtLeast(self $version): bool
    {
        return version_compare($this->value, $version->value, '>=');
    }
}

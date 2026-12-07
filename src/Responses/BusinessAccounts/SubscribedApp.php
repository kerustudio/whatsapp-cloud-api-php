<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\BusinessAccounts;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * An app that receives the business account's webhooks, with the account's alternate callback
 * URL when one is set.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/whatsapp-business-account/subscribed-apps-api
 */
final readonly class SubscribedApp
{
    public function __construct(
        public string $appId,
        public ?string $name,
        public ?string $link,
        public ?string $overrideCallbackUrl,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $app = Data::object($data, 'whatsapp_business_api_data');
        $appId = Data::id($app, 'id');

        if ($appId === null) {
            return null;
        }

        return new self($appId, Data::string($app, 'name'), Data::string($app, 'link'), Data::string($data, 'override_callback_uri'));
    }
}

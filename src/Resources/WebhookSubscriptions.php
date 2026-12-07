<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\WebhookSubscriptionsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Responses\BusinessAccounts\SubscribedApp;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;
use KeruStudio\WhatsAppCloudApi\Webhooks\WebhookOverride;
use SensitiveParameter;

/**
 * The apps that receive the business account's webhooks. The app making the request is the one
 * subscribed or unsubscribed. Subscribing again without an alternate callback URL removes the
 * account's override.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/manage-webhooks
 */
final readonly class WebhookSubscriptions implements WebhookSubscriptionsContract
{
    public function __construct(
        private TransporterContract $transporter,
        private string $businessAccountId,
    ) {}

    /**
     * @return list<SubscribedApp>
     */
    public function list(): array
    {
        $data = $this->transporter->request(Payload::get($this->path()));

        return array_values(array_filter(array_map(SubscribedApp::from(...), Data::objects($data, 'data'))));
    }

    public function subscribe(): void
    {
        $this->transporter->request(Payload::post($this->path()));
    }

    /**
     * Subscribes the app with an alternate callback URL for the account's webhooks, ahead of
     * the app's own.
     */
    public function overrideWebhook(string $callbackUrl, #[SensitiveParameter] string $verifyToken): void
    {
        $this->transporter->request(Payload::post($this->path(), (new WebhookOverride($callbackUrl, $verifyToken))->toArray()));
    }

    public function unsubscribe(): void
    {
        $this->transporter->request(Payload::delete($this->path()));
    }

    private function path(): string
    {
        return $this->businessAccountId.'/subscribed_apps';
    }
}

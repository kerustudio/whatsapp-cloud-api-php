<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\WebhookSubscriptionsContract;
use KeruStudio\WhatsAppCloudApi\Responses\BusinessAccounts\SubscribedApp;
use KeruStudio\WhatsAppCloudApi\Webhooks\WebhookOverride;
use PHPUnit\Framework\Assert;
use SensitiveParameter;

/**
 * The business account's subscription for one app, which starts subscribed without an
 * alternate callback URL.
 */
final class WebhookSubscriptionsFake implements WebhookSubscriptionsContract
{
    private bool $subscribed = true;

    private ?string $overrideCallbackUrl = null;

    /**
     * @return list<SubscribedApp>
     */
    public function list(): array
    {
        return $this->subscribed ? [new SubscribedApp('fake-app', 'Fake App', null, $this->overrideCallbackUrl)] : [];
    }

    public function subscribe(): void
    {
        $this->subscribed = true;
        $this->overrideCallbackUrl = null;
    }

    public function overrideWebhook(string $callbackUrl, #[SensitiveParameter] string $verifyToken): void
    {
        $this->subscribed = true;
        $this->overrideCallbackUrl = (new WebhookOverride($callbackUrl, $verifyToken))->callbackUrl;
    }

    public function unsubscribe(): void
    {
        $this->subscribed = false;
        $this->overrideCallbackUrl = null;
    }

    public function assertSubscribed(?string $callbackUrl = null): void
    {
        Assert::assertTrue($this->subscribed, 'The app is not subscribed to the business account.');

        if ($callbackUrl !== null) {
            Assert::assertSame($callbackUrl, $this->overrideCallbackUrl, 'The business account\'s webhooks go to another callback URL.');
        }
    }
}

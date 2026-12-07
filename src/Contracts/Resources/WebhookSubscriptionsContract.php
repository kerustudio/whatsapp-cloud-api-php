<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Responses\BusinessAccounts\SubscribedApp;

interface WebhookSubscriptionsContract
{
    /**
     * @return list<SubscribedApp>
     */
    public function list(): array;

    public function subscribe(): void;

    public function overrideWebhook(string $callbackUrl, string $verifyToken): void;

    public function unsubscribe(): void;
}

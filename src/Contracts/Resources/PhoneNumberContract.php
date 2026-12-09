<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\PhoneNumbers\CodeMethod;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\ConversationalAutomation;
use KeruStudio\WhatsAppCloudApi\Responses\Health\HealthStatus;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\BusinessPublicKey;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\DisplayNameRequest;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\PayloadEncryption;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\PhoneNumberInfo;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\WebhookConfiguration;

interface PhoneNumberContract
{
    public function retrieve(): PhoneNumberInfo;

    public function health(): HealthStatus;

    public function requestCode(CodeMethod $method, string $language): void;

    public function verifyCode(string $code): void;

    public function register(string $pin): void;

    public function enableLocalStorage(string $region): void;

    public function disableLocalStorage(): void;

    public function deregister(): void;

    public function setPin(string $pin): void;

    public function automation(): ConversationalAutomation;

    public function configureAutomation(ConversationalAutomation $automation): void;

    public function businessPublicKey(): BusinessPublicKey;

    /**
     * Uploads the public key of the 2048-bit RSA key pair your flow endpoint decrypts with.
     */
    public function setBusinessPublicKey(string $publicKey): void;

    public function requestDisplayName(string $name): void;

    public function displayNameRequest(): DisplayNameRequest;

    public function webhookConfiguration(): WebhookConfiguration;

    public function overrideWebhook(string $callbackUrl, string $verifyToken): void;

    public function removeWebhookOverride(): void;

    public function payloadEncryption(): PayloadEncryption;

    public function enablePayloadEncryption(string $publicKey): void;

    public function disablePayloadEncryption(): void;
}

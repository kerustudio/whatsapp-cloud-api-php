<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\PhoneNumbers\CodeMethod;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\ConversationalAutomation;
use KeruStudio\WhatsAppCloudApi\Responses\Health\HealthStatus;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\BusinessPublicKey;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\PhoneNumberInfo;

interface PhoneNumberContract
{
    public function retrieve(): PhoneNumberInfo;

    public function health(): HealthStatus;

    public function requestCode(CodeMethod $method, string $language): void;

    public function verifyCode(string $code): void;

    public function register(string $pin, ?string $dataLocalizationRegion = null): void;

    public function deregister(): void;

    public function setPin(string $pin): void;

    public function automation(): ConversationalAutomation;

    public function configureAutomation(ConversationalAutomation $automation): void;

    public function businessPublicKey(): BusinessPublicKey;

    /**
     * Uploads the public key of the 2048-bit RSA key pair your flow endpoint decrypts with.
     */
    public function setBusinessPublicKey(string $publicKey): void;
}

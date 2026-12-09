<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PhoneNumberContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\CodeMethod;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\ConversationalAutomation;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\NameStatus;
use KeruStudio\WhatsAppCloudApi\Resources\PhoneNumber;
use KeruStudio\WhatsAppCloudApi\Responses\Health\HealthStatus;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\BusinessPublicKey;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\DisplayNameRequest;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\PayloadEncryption;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\PhoneNumberInfo;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\WebhookConfiguration;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Webhooks\WebhookOverride;
use PHPUnit\Framework\Assert;
use SensitiveParameter;

/**
 * A phone number that starts verified and connected. Verification codes are `123456`
 * unless a test sets another with {@see expectCode()}. A requested display name waits for
 * {@see approveDisplayName()}, and then applies at the next registration, as Meta's does.
 * Local storage changes only while the number is deregistered.
 */
final class PhoneNumberFake implements PhoneNumberContract
{
    private string $expectedCode = '123456';

    private bool $verified = true;

    private bool $registered = true;

    private ?string $pin = null;

    private ?CodeMethod $codeRequestedBy = null;

    private ConversationalAutomation $automation;

    private ?string $publicKey = null;

    private string $verifiedName = 'Fake Business';

    private ?string $requestedName = null;

    private ?NameStatus $requestedNameStatus = null;

    private ?string $webhookOverride = null;

    private ?string $clientEncryptionKey = null;

    private ?string $localStorageRegion = null;

    public function __construct(private readonly string $phoneNumberId = 'fake-phone-number')
    {
        $this->automation = ConversationalAutomation::from([]);
    }

    public function retrieve(): PhoneNumberInfo
    {
        return PhoneNumberInfo::from([
            'id' => $this->phoneNumberId,
            'verified_name' => $this->verifiedName,
            'status' => $this->registered ? 'CONNECTED' : 'DISCONNECTED',
            'quality_rating' => 'GREEN',
            'code_verification_status' => $this->verified ? 'VERIFIED' : 'NOT_VERIFIED',
        ]) ?? throw FakeErrors::unknownObject($this->phoneNumberId);
    }

    public function health(): HealthStatus
    {
        return HealthStatus::from(['can_send_message' => $this->registered ? 'AVAILABLE' : 'BLOCKED']);
    }

    public function requestCode(CodeMethod $method, string $language): void
    {
        if ($this->verified) {
            throw FakeErrors::invalidParameter('The phone number is already verified (136024).');
        }

        $this->codeRequestedBy = $method;
    }

    public function verifyCode(#[SensitiveParameter] string $code): void
    {
        if (! $this->codeRequestedBy instanceof CodeMethod || $code !== $this->expectedCode) {
            throw FakeErrors::invalidParameter('The verification code is incorrect.');
        }

        $this->verified = true;
    }

    public function register(#[SensitiveParameter] string $pin): void
    {
        Guard::sixDigits($pin, 'PIN');

        if (! $this->verified) {
            throw FakeErrors::invalidParameter('Verify the phone number before registering it.');
        }

        if ($this->pin !== null && $this->pin !== $pin) {
            throw FakeErrors::invalidParameter('The two-step verification PIN is incorrect.');
        }

        $this->pin = $pin;
        $this->registered = true;

        if ($this->requestedName !== null && $this->requestedNameStatus === NameStatus::Approved) {
            $this->verifiedName = $this->requestedName;
            $this->requestedName = $this->requestedNameStatus = null;
        }
    }

    public function deregister(): void
    {
        $this->registered = false;
    }

    public function enableLocalStorage(string $region): void
    {
        if (! in_array($region, PhoneNumber::DATA_LOCALIZATION_REGIONS, true)) {
            throw InvalidRequest::invalid("data localization region [{$region}]", 'must be one of '.implode(', ', PhoneNumber::DATA_LOCALIZATION_REGIONS));
        }

        $this->changeLocalStorage($region);
    }

    public function disableLocalStorage(): void
    {
        $this->changeLocalStorage(null);
    }

    public function setPin(#[SensitiveParameter] string $pin): void
    {
        Guard::sixDigits($pin, 'PIN');
        $this->pin = $pin;
    }

    public function automation(): ConversationalAutomation
    {
        return $this->automation;
    }

    /**
     * Applies the parts set, keeping the rest, as Meta does.
     */
    public function configureAutomation(ConversationalAutomation $automation): void
    {
        if ($automation->isEmpty()) {
            throw InvalidRequest::invalid('conversational automation', 'changes nothing');
        }

        $merged = $this->automation;

        if ($automation->prompts !== null) {
            $merged = $merged->prompts(...$automation->prompts);
        }

        if ($automation->commands !== null) {
            $merged = $merged->commands(...$automation->commands);
        }

        if ($automation->welcomeMessage !== null) {
            $merged = $merged->welcomeMessage($automation->welcomeMessage);
        }

        $this->automation = $merged;
    }

    public function businessPublicKey(): BusinessPublicKey
    {
        return new BusinessPublicKey($this->publicKey, $this->publicKey === null ? null : BusinessPublicKey::VALID);
    }

    public function setBusinessPublicKey(string $publicKey): void
    {
        $this->publicKey = Guard::filled($publicKey, 'business public key');
    }

    /**
     * Starts the number unverified and deregistered, as a newly added number is.
     */
    public function requestDisplayName(string $name): void
    {
        $this->requestedName = Guard::filled($name, 'display name');
        $this->requestedNameStatus = NameStatus::PendingReview;
    }

    public function displayNameRequest(): DisplayNameRequest
    {
        return new DisplayNameRequest($this->requestedName, $this->requestedNameStatus?->value);
    }

    public function webhookConfiguration(): WebhookConfiguration
    {
        return new WebhookConfiguration($this->webhookOverride, null, null);
    }

    public function overrideWebhook(string $callbackUrl, #[SensitiveParameter] string $verifyToken): void
    {
        $this->webhookOverride = (new WebhookOverride($callbackUrl, $verifyToken))->callbackUrl;
    }

    public function removeWebhookOverride(): void
    {
        $this->webhookOverride = null;
    }

    public function payloadEncryption(): PayloadEncryption
    {
        if ($this->clientEncryptionKey === null) {
            return new PayloadEncryption(false);
        }

        return new PayloadEncryption(true, hash('sha256', $this->clientEncryptionKey), 'fake-cloud-encryption-key');
    }

    public function enablePayloadEncryption(string $publicKey): void
    {
        $this->clientEncryptionKey = Guard::filled($publicKey, 'client encryption key');
    }

    public function disablePayloadEncryption(): void
    {
        $this->clientEncryptionKey = null;
    }

    /**
     * Approves the requested display name, as Meta's review would.
     */
    public function approveDisplayName(): self
    {
        if ($this->requestedName === null) {
            throw FakeErrors::invalidParameter('No display name was requested.');
        }

        $this->requestedNameStatus = NameStatus::Approved;

        return $this;
    }

    public function unverified(): self
    {
        $this->verified = false;
        $this->registered = false;

        return $this;
    }

    public function expectCode(string $code): self
    {
        $this->expectedCode = $code;

        return $this;
    }

    public function assertCodeRequested(CodeMethod $method): void
    {
        Assert::assertSame($method, $this->codeRequestedBy, "No verification code was requested by {$method->value}.");
    }

    public function assertLocalStorage(?string $region): void
    {
        Assert::assertSame($region, $this->localStorageRegion, 'The local storage region differs.');
    }

    public function assertRegistered(): void
    {
        Assert::assertTrue($this->registered, 'The phone number is not registered.');
    }

    private function changeLocalStorage(?string $region): void
    {
        if ($this->registered) {
            throw FakeErrors::invalidParameter('Deregister the phone number before changing its local storage.');
        }

        $this->localStorageRegion = $region;
    }
}

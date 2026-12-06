<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PhoneNumberContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\CodeMethod;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\ConversationalAutomation;
use KeruStudio\WhatsAppCloudApi\Resources\PhoneNumber;
use KeruStudio\WhatsAppCloudApi\Responses\Health\HealthStatus;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\BusinessPublicKey;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\PhoneNumberInfo;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use PHPUnit\Framework\Assert;
use SensitiveParameter;

/**
 * A phone number that starts verified and connected. Verification codes are `123456`
 * unless a test sets another with {@see expectCode()}.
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

    public function __construct(private readonly string $phoneNumberId = 'fake-phone-number')
    {
        $this->automation = ConversationalAutomation::from([]);
    }

    public function retrieve(): PhoneNumberInfo
    {
        return PhoneNumberInfo::from([
            'id' => $this->phoneNumberId,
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

    public function register(#[SensitiveParameter] string $pin, ?string $dataLocalizationRegion = null): void
    {
        $this->assertSixDigits($pin);

        if ($dataLocalizationRegion !== null && ! in_array($dataLocalizationRegion, PhoneNumber::DATA_LOCALIZATION_REGIONS, true)) {
            throw InvalidRequest::invalid("data localization region [{$dataLocalizationRegion}]", 'is not supported');
        }

        if (! $this->verified) {
            throw FakeErrors::invalidParameter('Verify the phone number before registering it.');
        }

        if ($this->pin !== null && $this->pin !== $pin) {
            throw FakeErrors::invalidParameter('The two-step verification PIN is incorrect.');
        }

        $this->pin = $pin;
        $this->registered = true;
    }

    public function deregister(): void
    {
        $this->registered = false;
    }

    public function setPin(#[SensitiveParameter] string $pin): void
    {
        $this->assertSixDigits($pin);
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

    public function assertRegistered(): void
    {
        Assert::assertTrue($this->registered, 'The phone number is not registered.');
    }

    private function assertSixDigits(string $pin): void
    {
        if (preg_match('/^\d{6}$/', $pin) !== 1) {
            throw InvalidRequest::invalid('PIN', 'must be 6 digits');
        }
    }
}

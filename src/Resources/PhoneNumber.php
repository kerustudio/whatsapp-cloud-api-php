<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PhoneNumberContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\CodeMethod;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\ConversationalAutomation;
use KeruStudio\WhatsAppCloudApi\Responses\Health\HealthStatus;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\BusinessPublicKey;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\DisplayNameRequest;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\PayloadEncryption;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\PhoneNumberInfo;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\WebhookConfiguration;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;
use KeruStudio\WhatsAppCloudApi\Webhooks\WebhookOverride;
use SensitiveParameter;

/**
 * The client's own business phone number: its details and health, verification,
 * registration, two-step verification PIN, display name, webhook callback URL, payload
 * encryption and conversational components. Local storage keeps the number's data at rest
 * in one of the countries Meta lists for it.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/business-phone-numbers/phone-numbers
 */
final readonly class PhoneNumber implements PhoneNumberContract
{
    public const DATA_LOCALIZATION_REGIONS = ['AU', 'ID', 'IN', 'JP', 'SG', 'KR', 'DE', 'CH', 'GB', 'BR', 'BH', 'ZA', 'AE', 'CA'];

    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
    ) {}

    public function retrieve(): PhoneNumberInfo
    {
        $data = $this->transporter->request(Payload::get($this->phoneNumberId, ['fields' => PhoneNumberInfo::FIELDS]));

        return PhoneNumberInfo::from($data) ?? throw UnexpectedResponse::missing('phone number ID', $data);
    }

    /**
     * Whether the number can send messages, with the reasons when it can't.
     */
    public function health(): HealthStatus
    {
        $data = $this->transporter->request(Payload::get($this->phoneNumberId, ['fields' => 'health_status']));

        return HealthStatus::from(Data::object($data, 'health_status'));
    }

    /**
     * Sends a verification code to the number by SMS or voice call. Meta refuses this for a
     * number already verified (error 136024).
     *
     * @param  string  $language  a language code such as `en` or `en_US`
     */
    public function requestCode(CodeMethod $method, string $language): void
    {
        $this->transporter->request(Payload::post($this->phoneNumberId.'/request_code', query: [
            'code_method' => $method->value,
            'language' => Guard::filled($language, 'language'),
        ]));
    }

    public function verifyCode(#[SensitiveParameter] string $code): void
    {
        $this->transporter->request(Payload::post($this->phoneNumberId.'/verify_code', ['code' => Guard::sixDigits($code, 'verification code')]));
    }

    /**
     * Registers the verified number with Cloud API. The PIN is the number's two-step
     * verification PIN, or becomes it when none is set. Meta allows 10 registration requests
     * per number in 72 hours.
     */
    public function register(#[SensitiveParameter] string $pin): void
    {
        $this->transporter->request(Payload::post($this->phoneNumberId.'/register', [
            'messaging_product' => 'whatsapp',
            'pin' => Guard::sixDigits($pin, 'PIN'),
        ]));
    }

    /**
     * Keeps the number's message content at rest in one region. Meta changes local storage
     * only while the number is unregistered.
     *
     * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/local-storage
     */
    public function enableLocalStorage(string $region): void
    {
        if (! in_array($region, self::DATA_LOCALIZATION_REGIONS, true)) {
            throw InvalidRequest::invalid("data localization region [{$region}]", 'must be one of '.implode(', ', self::DATA_LOCALIZATION_REGIONS));
        }

        $this->transporter->request(Payload::post($this->phoneNumberId.'/settings', ['storage_configuration' => [
            'status' => 'IN_COUNTRY_STORAGE_ENABLED',
            'data_localization_region' => $region,
        ]]));
    }

    /**
     * Stops keeping the number's message content in one region. Meta changes local storage
     * only while the number is unregistered.
     *
     * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/local-storage#disable-local-storage
     */
    public function disableLocalStorage(): void
    {
        $this->transporter->request(Payload::post($this->phoneNumberId.'/settings', ['storage_configuration' => [
            'status' => 'IN_COUNTRY_STORAGE_DISABLED',
        ]]));
    }

    /**
     * Makes the number unusable with Cloud API until it is registered again. Its messages
     * and local storage setting are kept.
     */
    public function deregister(): void
    {
        $this->transporter->request(Payload::post($this->phoneNumberId.'/deregister'));
    }

    /**
     * Sets a new two-step verification PIN. The current one isn't needed.
     */
    public function setPin(#[SensitiveParameter] string $pin): void
    {
        $this->transporter->request(Payload::post($this->phoneNumberId, ['pin' => Guard::sixDigits($pin, 'PIN')]));
    }

    public function automation(): ConversationalAutomation
    {
        $data = $this->transporter->request(Payload::get($this->phoneNumberId, ['fields' => 'conversational_automation']));

        return ConversationalAutomation::from(Data::object($data, 'conversational_automation'));
    }

    /**
     * Sets the parts of the configuration given. The rest stay as they are.
     */
    public function configureAutomation(ConversationalAutomation $automation): void
    {
        $this->transporter->request(Payload::post($this->phoneNumberId.'/conversational_automation', $automation->toArray()));
    }

    /**
     * The public key stored for flow endpoints, and whether Meta's signature of it is valid.
     *
     * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/flows/guides/whatsapp-business-encryption
     */
    public function businessPublicKey(): BusinessPublicKey
    {
        return BusinessPublicKey::from($this->transporter->request(Payload::get($this->phoneNumberId.'/whatsapp_business_encryption')));
    }

    /**
     * Uploads the public key of the 2048-bit RSA key pair your flow endpoint decrypts with,
     * in PEM format. Each phone number needs it set.
     */
    public function setBusinessPublicKey(string $publicKey): void
    {
        $this->transporter->request(Payload::post($this->phoneNumberId.'/whatsapp_business_encryption', [
            'business_public_key' => Guard::filled($publicKey, 'business public key'),
        ]));
    }

    /**
     * Submits a new display name for review. Meta allows 10 changes in 30 days. An approved
     * name applies once the number is registered again, within 14 days. A number with Official
     * Business Account status changes its name through Meta's support instead.
     *
     * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/display-names#update-display-name-via-api
     */
    public function requestDisplayName(string $name): void
    {
        $this->transporter->request(Payload::post($this->phoneNumberId, query: ['new_display_name' => Guard::filled($name, 'display name')]));
    }

    public function displayNameRequest(): DisplayNameRequest
    {
        return DisplayNameRequest::from($this->transporter->request(Payload::get($this->phoneNumberId, ['fields' => DisplayNameRequest::FIELDS])));
    }

    public function webhookConfiguration(): WebhookConfiguration
    {
        $data = $this->transporter->request(Payload::get($this->phoneNumberId, ['fields' => 'webhook_configuration']));

        return WebhookConfiguration::from(Data::object($data, 'webhook_configuration'));
    }

    /**
     * Sends the number's webhooks to another callback URL, ahead of its business account's
     * and the app's.
     */
    public function overrideWebhook(string $callbackUrl, #[SensitiveParameter] string $verifyToken): void
    {
        $override = new WebhookOverride($callbackUrl, $verifyToken);

        $this->transporter->request(Payload::post($this->phoneNumberId, ['webhook_configuration' => $override->toArray()]));
    }

    /**
     * Sends the number's webhooks back to its business account's or the app's callback URL.
     */
    public function removeWebhookOverride(): void
    {
        $this->transporter->request(Payload::post($this->phoneNumberId, ['webhook_configuration' => ['override_callback_uri' => '']]));
    }

    public function payloadEncryption(): PayloadEncryption
    {
        $data = $this->transporter->request(Payload::get($this->phoneNumberId.'/settings'));

        return PayloadEncryption::from(Data::object($data, 'payload_encryption'));
    }

    /**
     * Encrypts the number's message requests, responses and echo webhooks as JWE, with the
     * public key of the business's 2048-bit RSA key pair, base64 encoded.
     *
     * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/messages/payload-encryption
     */
    public function enablePayloadEncryption(string $publicKey): void
    {
        $this->transporter->request(Payload::post($this->phoneNumberId.'/settings', ['payload_encryption' => [
            'status' => 'enabled',
            'client_encryption_key' => Guard::filled($publicKey, 'client encryption key'),
        ]]));
    }

    public function disablePayloadEncryption(): void
    {
        $this->transporter->request(Payload::post($this->phoneNumberId.'/settings', ['payload_encryption' => ['status' => 'disabled']]));
    }
}

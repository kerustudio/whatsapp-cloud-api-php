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
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\PhoneNumberInfo;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;
use SensitiveParameter;

/**
 * The client's own business phone number: its details and health, verification,
 * registration, two-step verification PIN and conversational components.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/business-phone-numbers/phone-numbers
 */
final readonly class PhoneNumber implements PhoneNumberContract
{
    /**
     * Countries where a number's data at rest can be kept, as Meta lists them for local storage.
     */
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
        $this->transporter->request(Payload::post($this->phoneNumberId.'/verify_code', ['code' => $this->digits($code, 'verification code')]));
    }

    /**
     * Registers the verified number with Cloud API. The PIN is the number's two-step
     * verification PIN, or becomes it when none is set. A region turns on local storage.
     * Meta allows 10 registration requests per number in 72 hours.
     */
    public function register(#[SensitiveParameter] string $pin, ?string $dataLocalizationRegion = null): void
    {
        $body = ['messaging_product' => 'whatsapp', 'pin' => $this->digits($pin, 'PIN')];

        if ($dataLocalizationRegion !== null) {
            if (! in_array($dataLocalizationRegion, self::DATA_LOCALIZATION_REGIONS, true)) {
                throw InvalidRequest::invalid("data localization region [{$dataLocalizationRegion}]", 'must be one of '.implode(', ', self::DATA_LOCALIZATION_REGIONS));
            }

            $body['data_localization_region'] = $dataLocalizationRegion;
        }

        $this->transporter->request(Payload::post($this->phoneNumberId.'/register', $body));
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
        $this->transporter->request(Payload::post($this->phoneNumberId, ['pin' => $this->digits($pin, 'PIN')]));
    }

    public function automation(): ConversationalAutomation
    {
        $data = $this->transporter->request(Payload::get($this->phoneNumberId, ['fields' => 'conversational_automation']));

        return ConversationalAutomation::from(Data::object($data, 'conversational_automation'));
    }

    /**
     * Sets the parts of the configuration given; the rest stay as they are.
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

    private function digits(string $value, string $field): string
    {
        if (preg_match('/^\d{6}$/', $value) !== 1) {
            throw InvalidRequest::invalid($field, 'must be 6 digits');
        }

        return $value;
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi;

use KeruStudio\WhatsAppCloudApi\Contracts\PartnerClientContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidConfiguration;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\ClientBusinesses;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\CreditLines;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\EmbeddedSignup;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\MessageHistory;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\Migrations;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\PartnerBusinessAccounts;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\PartnerPhoneNumbers;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\PreverifiedNumbers;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\Solutions;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use SensitiveParameter;

/**
 * A client for a Tech Provider's or Solution Partner's app and business portfolio, with a
 * system user token. It onboards customers through Embedded Signup and manages their business
 * accounts, phone numbers, multi-partner solutions and lines of credit.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/overview
 */
final readonly class PartnerClient implements PartnerClientContract
{
    public function __construct(
        private TransporterContract $transporter,
        private ?string $appId = null,
        #[SensitiveParameter] private ?string $appSecret = null,
        private ?string $businessId = null,
    ) {}

    /**
     * @throws InvalidConfiguration when the client has no Meta app ID
     */
    public function signup(): EmbeddedSignup
    {
        return new EmbeddedSignup($this->transporter, $this->appId ?? throw InvalidConfiguration::appIdRequired('Embedded Signup'), $this->appSecret);
    }

    /**
     * @throws InvalidConfiguration when the client has no business portfolio ID
     */
    public function businessAccounts(): PartnerBusinessAccounts
    {
        return new PartnerBusinessAccounts($this->transporter, $this->businessId ?? throw InvalidConfiguration::businessRequired('Business account lists'));
    }

    public function phoneNumbers(string $businessAccountId): PartnerPhoneNumbers
    {
        return new PartnerPhoneNumbers($this->transporter, Guard::filled($businessAccountId, 'business account ID'));
    }

    /**
     * @throws InvalidConfiguration when the client has no business portfolio ID
     */
    public function preverifiedNumbers(): PreverifiedNumbers
    {
        return new PreverifiedNumbers($this->transporter, $this->businessId ?? throw InvalidConfiguration::businessRequired('Pre-verified phone numbers'));
    }

    /**
     * @throws InvalidConfiguration when the client has no Meta app ID
     */
    public function solutions(): Solutions
    {
        return new Solutions($this->transporter, $this->appId ?? throw InvalidConfiguration::appIdRequired('Multi-partner solutions'));
    }

    /**
     * @throws InvalidConfiguration when the client has no Meta app ID
     */
    public function migrations(): Migrations
    {
        return new Migrations($this->transporter, $this->appId ?? throw InvalidConfiguration::appIdRequired('Migration intents'));
    }

    /**
     * @throws InvalidConfiguration when the client has no business portfolio ID
     */
    public function creditLines(): CreditLines
    {
        return new CreditLines($this->transporter, $this->businessId ?? throw InvalidConfiguration::businessRequired('Lines of credit'));
    }

    /**
     * @throws InvalidConfiguration when the client has no Meta app ID
     */
    public function clientBusinesses(): ClientBusinesses
    {
        return new ClientBusinesses($this->transporter, $this->appId ?? throw InvalidConfiguration::appIdRequired('Connected client businesses'));
    }

    public function messageHistory(string $phoneNumberId): MessageHistory
    {
        return new MessageHistory($this->transporter, Guard::filled($phoneNumberId, 'phone number ID'));
    }

    public function appId(): ?string
    {
        return $this->appId;
    }

    public function businessId(): ?string
    {
        return $this->businessId;
    }
}

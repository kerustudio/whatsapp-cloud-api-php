<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi;

use KeruStudio\WhatsAppCloudApi\Contracts\ClientContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidConfiguration;
use KeruStudio\WhatsAppCloudApi\Resources\Analytics;
use KeruStudio\WhatsAppCloudApi\Resources\BlockedUsers;
use KeruStudio\WhatsAppCloudApi\Resources\BusinessAccount;
use KeruStudio\WhatsAppCloudApi\Resources\BusinessCompliance;
use KeruStudio\WhatsAppCloudApi\Resources\BusinessProfile;
use KeruStudio\WhatsAppCloudApi\Resources\BusinessUsernames;
use KeruStudio\WhatsAppCloudApi\Resources\CallPermissions;
use KeruStudio\WhatsAppCloudApi\Resources\Calls;
use KeruStudio\WhatsAppCloudApi\Resources\CallSettings;
use KeruStudio\WhatsAppCloudApi\Resources\CommerceSettings;
use KeruStudio\WhatsAppCloudApi\Resources\ContactBook;
use KeruStudio\WhatsAppCloudApi\Resources\Flows;
use KeruStudio\WhatsAppCloudApi\Resources\Groups;
use KeruStudio\WhatsAppCloudApi\Resources\MarketingMessages;
use KeruStudio\WhatsAppCloudApi\Resources\Media;
use KeruStudio\WhatsAppCloudApi\Resources\Messages;
use KeruStudio\WhatsAppCloudApi\Resources\OfficialBusinessAccount;
use KeruStudio\WhatsAppCloudApi\Resources\PaymentConfigurations;
use KeruStudio\WhatsAppCloudApi\Resources\Payments;
use KeruStudio\WhatsAppCloudApi\Resources\PhoneNumber;
use KeruStudio\WhatsAppCloudApi\Resources\PhoneNumbers;
use KeruStudio\WhatsAppCloudApi\Resources\QrCodes;
use KeruStudio\WhatsAppCloudApi\Resources\TemplateGroups;
use KeruStudio\WhatsAppCloudApi\Resources\Templates;
use KeruStudio\WhatsAppCloudApi\Resources\Uploads;
use KeruStudio\WhatsAppCloudApi\Resources\WelcomeSequences;

final readonly class Client implements ClientContract
{
    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
        private ?string $businessAccountId = null,
        private ?string $appId = null,
    ) {}

    public function messages(): Messages
    {
        return new Messages($this->transporter, $this->phoneNumberId);
    }

    public function media(): Media
    {
        return new Media($this->transporter, $this->phoneNumberId);
    }

    public function groups(): Groups
    {
        return new Groups($this->transporter, $this->phoneNumberId);
    }

    public function blockedUsers(): BlockedUsers
    {
        return new BlockedUsers($this->transporter, $this->phoneNumberId);
    }

    public function username(): BusinessUsernames
    {
        return new BusinessUsernames($this->transporter, $this->phoneNumberId);
    }

    public function contactBook(): ContactBook
    {
        return new ContactBook($this->transporter, $this->phoneNumberId);
    }

    /**
     * Marketing templates sent from the client's phone number. Its account settings need the
     * WhatsApp Business Account ID.
     */
    public function marketingMessages(): MarketingMessages
    {
        return new MarketingMessages($this->transporter, $this->phoneNumberId, $this->businessAccountId);
    }

    /**
     * @throws InvalidConfiguration when the client has no WhatsApp Business Account ID
     */
    public function templates(): Templates
    {
        return new Templates($this->transporter, $this->businessAccountId ?? throw InvalidConfiguration::businessAccountRequired('Templates'));
    }

    /**
     * @throws InvalidConfiguration when the client has no WhatsApp Business Account ID
     */
    public function templateGroups(): TemplateGroups
    {
        return new TemplateGroups($this->transporter, $this->businessAccountId ?? throw InvalidConfiguration::businessAccountRequired('Template groups'));
    }

    /**
     * @throws InvalidConfiguration when the client has no WhatsApp Business Account ID
     */
    public function flows(): Flows
    {
        return new Flows($this->transporter, $this->businessAccountId ?? throw InvalidConfiguration::businessAccountRequired('Flows'));
    }

    /**
     * The client's own phone number.
     */
    public function phoneNumber(): PhoneNumber
    {
        return new PhoneNumber($this->transporter, $this->phoneNumberId);
    }

    public function businessProfile(): BusinessProfile
    {
        return new BusinessProfile($this->transporter, $this->phoneNumberId);
    }

    public function commerceSettings(): CommerceSettings
    {
        return new CommerceSettings($this->transporter, $this->phoneNumberId);
    }

    public function callPermissions(): CallPermissions
    {
        return new CallPermissions($this->transporter, $this->phoneNumberId);
    }

    public function calls(): Calls
    {
        return new Calls($this->transporter, $this->phoneNumberId);
    }

    public function callSettings(): CallSettings
    {
        return new CallSettings($this->transporter, $this->phoneNumberId);
    }

    public function payments(): Payments
    {
        return new Payments($this->transporter, $this->phoneNumberId);
    }

    public function paymentConfigurations(): PaymentConfigurations
    {
        return new PaymentConfigurations($this->transporter, $this->businessAccountId ?? throw InvalidConfiguration::businessAccountRequired('Payment configurations'));
    }

    /**
     * Every phone number of the WhatsApp Business Account.
     *
     * @throws InvalidConfiguration when the client has no WhatsApp Business Account ID
     */
    public function phoneNumbers(): PhoneNumbers
    {
        return new PhoneNumbers($this->transporter, $this->businessAccountId ?? throw InvalidConfiguration::businessAccountRequired('Phone number lists'));
    }

    /**
     * @throws InvalidConfiguration when the client has no WhatsApp Business Account ID
     */
    public function analytics(): Analytics
    {
        return new Analytics($this->transporter, $this->businessAccountId ?? throw InvalidConfiguration::businessAccountRequired('Analytics'));
    }

    /**
     * @throws InvalidConfiguration when the client has no Meta app ID
     */
    public function uploads(): Uploads
    {
        return new Uploads($this->transporter, $this->appId ?? throw InvalidConfiguration::appIdRequired('Resumable uploads'));
    }

    public function qrCodes(): QrCodes
    {
        return new QrCodes($this->transporter, $this->phoneNumberId);
    }

    public function officialBusinessAccount(): OfficialBusinessAccount
    {
        return new OfficialBusinessAccount($this->transporter, $this->phoneNumberId);
    }

    public function complianceInfo(): BusinessCompliance
    {
        return new BusinessCompliance($this->transporter, $this->phoneNumberId);
    }

    /**
     * @throws InvalidConfiguration when the client has no WhatsApp Business Account ID
     */
    public function businessAccount(): BusinessAccount
    {
        return new BusinessAccount($this->transporter, $this->businessAccountId ?? throw InvalidConfiguration::businessAccountRequired('Business account management'));
    }

    /**
     * @throws InvalidConfiguration when the client has no WhatsApp Business Account ID
     */
    public function welcomeSequences(): WelcomeSequences
    {
        return new WelcomeSequences($this->transporter, $this->businessAccountId ?? throw InvalidConfiguration::businessAccountRequired('Welcome message sequences'));
    }

    public function phoneNumberId(): string
    {
        return $this->phoneNumberId;
    }

    public function businessAccountId(): ?string
    {
        return $this->businessAccountId;
    }
}

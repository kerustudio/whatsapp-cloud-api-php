<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\AnalyticsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\BlockedUsersContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\BusinessProfileContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\BusinessUsernamesContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\CallPermissionsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\CallsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\CallSettingsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\CommerceSettingsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\ContactBookContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\FlowsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\GroupsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\MarketingMessagesContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\MediaContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\MessagesContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PaymentConfigurationsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PaymentsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PhoneNumberContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PhoneNumbersContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\TemplateGroupsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\TemplatesContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\UploadsContract;

interface ClientContract
{
    public function messages(): MessagesContract;

    public function media(): MediaContract;

    public function groups(): GroupsContract;

    public function blockedUsers(): BlockedUsersContract;

    public function username(): BusinessUsernamesContract;

    public function contactBook(): ContactBookContract;

    public function templates(): TemplatesContract;

    public function templateGroups(): TemplateGroupsContract;

    public function uploads(): UploadsContract;

    public function flows(): FlowsContract;

    public function phoneNumber(): PhoneNumberContract;

    public function businessProfile(): BusinessProfileContract;

    public function commerceSettings(): CommerceSettingsContract;

    public function callPermissions(): CallPermissionsContract;

    public function calls(): CallsContract;

    public function callSettings(): CallSettingsContract;

    public function payments(): PaymentsContract;

    public function paymentConfigurations(): PaymentConfigurationsContract;

    public function phoneNumbers(): PhoneNumbersContract;

    public function analytics(): AnalyticsContract;

    public function marketingMessages(): MarketingMessagesContract;

    public function phoneNumberId(): string;
}

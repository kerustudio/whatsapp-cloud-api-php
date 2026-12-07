<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\ClientBusinessesContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\CreditLinesContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\EmbeddedSignupContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\MessageHistoryContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\MigrationsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PartnerBusinessAccountsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PartnerPhoneNumbersContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PreverifiedNumbersContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\SolutionsContract;

interface PartnerClientContract
{
    public function signup(): EmbeddedSignupContract;

    public function businessAccounts(): PartnerBusinessAccountsContract;

    public function phoneNumbers(string $businessAccountId): PartnerPhoneNumbersContract;

    public function preverifiedNumbers(): PreverifiedNumbersContract;

    public function solutions(): SolutionsContract;

    public function migrations(): MigrationsContract;

    public function creditLines(): CreditLinesContract;

    public function clientBusinesses(): ClientBusinessesContract;

    public function messageHistory(string $phoneNumberId): MessageHistoryContract;

    public function appId(): ?string;

    public function businessId(): ?string;
}

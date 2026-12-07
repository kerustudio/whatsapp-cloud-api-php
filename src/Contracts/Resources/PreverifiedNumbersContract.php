<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\PhoneNumbers\CodeMethod;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\CodeVerificationStatus;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\BusinessReference;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\PreverifiedNumber;

interface PreverifiedNumbersContract
{
    public function add(string $phoneNumber): string;

    /**
     * @return Page<PreverifiedNumber>
     */
    public function list(?CodeVerificationStatus $status = null, ?int $limit = null, ?string $after = null, ?string $before = null): Page;

    public function retrieve(string $id): PreverifiedNumber;

    public function requestCode(string $id, CodeMethod $method, string $language): void;

    public function verifyCode(string $id, string $code): void;

    public function delete(string $id): void;

    /**
     * @return Page<BusinessReference>
     */
    public function partners(string $id, ?int $limit = null, ?string $after = null, ?string $before = null): Page;

    public function share(string $id, string $partnerBusinessId): void;

    public function unshare(string $id, string $partnerBusinessId): void;
}

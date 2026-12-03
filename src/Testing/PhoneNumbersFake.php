<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PhoneNumbersContract;
use KeruStudio\WhatsAppCloudApi\Resources\PhoneNumbers;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\PhoneNumberInfo;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * Lists the phone numbers a test adds with {@see add()}.
 */
final class PhoneNumbersFake implements PhoneNumbersContract
{
    /** @var list<PhoneNumberInfo> */
    private array $phoneNumbers = [];

    /**
     * Every phone number on one page.
     *
     * @return Page<PhoneNumberInfo>
     */
    public function list(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, PhoneNumbers::MAX_PAGE_SIZE, 'page size');

        return new Page($this->phoneNumbers, null, null, false);
    }

    /**
     * Adds a connected, verified phone number with a green quality rating, unless the
     * fields say otherwise.
     *
     * @param  array<string, mixed>  $fields  as Meta returns them, such as `status`
     */
    public function add(string $id, string $displayPhoneNumber, string $verifiedName, array $fields = []): PhoneNumberInfo
    {
        $phoneNumber = PhoneNumberInfo::from([
            'id' => $id,
            'display_phone_number' => $displayPhoneNumber,
            'verified_name' => $verifiedName,
            'status' => 'CONNECTED',
            'quality_rating' => 'GREEN',
            'code_verification_status' => 'VERIFIED',
            ...$fields,
        ]) ?? throw FakeErrors::unknownObject($id);

        $this->phoneNumbers[] = $phoneNumber;

        return $phoneNumber;
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing\Partners;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PartnerPhoneNumbersContract;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\PartnerPhoneNumbers;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\PhoneNumberInfo;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Testing\FakeErrors;
use KeruStudio\WhatsAppCloudApi\Testing\PhoneNumbersFake;

/**
 * A customer's business account with the phone numbers a test adds. A new number waits
 * unverified and unregistered, and the same number can't be added twice.
 */
final class PartnerPhoneNumbersFake implements PartnerPhoneNumbersContract
{
    private readonly PhoneNumbersFake $phoneNumbers;

    private int $added = 0;

    public function __construct(private readonly string $businessAccountId)
    {
        $this->phoneNumbers = new PhoneNumbersFake;
    }

    public function add(string $countryCode, string $phoneNumber, string $verifiedName): string
    {
        $display = '+'.Guard::digits($countryCode, 1, 3, 'country calling code').' '
            .Guard::digits($phoneNumber, PartnerPhoneNumbers::MIN_NUMBER_LENGTH, PartnerPhoneNumbers::MAX_NUMBER_LENGTH, 'phone number');

        foreach ($this->phoneNumbers->list()->items as $existing) {
            if ($existing->displayPhoneNumber === $display) {
                throw FakeErrors::invalidParameter("{$display} is already in the business account.");
            }
        }

        $id = sprintf('%s%04d', $this->businessAccountId, ++$this->added);

        $this->phoneNumbers->add($id, $display, Guard::filled($verifiedName, 'verified name'), [
            'status' => 'PENDING',
            'code_verification_status' => 'NOT_VERIFIED',
        ]);

        return $id;
    }

    /**
     * @return Page<PhoneNumberInfo>
     */
    public function list(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        return $this->phoneNumbers->list($limit, $after, $before);
    }
}

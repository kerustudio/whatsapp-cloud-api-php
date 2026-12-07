<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources\Partners;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PartnerPhoneNumbersContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Resources\PhoneNumbers;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\PhoneNumberInfo;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * The phone numbers of a customer's business account, as its solution partner manages them. A
 * number added here is verified and registered through its own phone number ID.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/registering-phone-numbers
 */
final readonly class PartnerPhoneNumbers implements PartnerPhoneNumbersContract
{
    public const MIN_NUMBER_LENGTH = 4;

    public const MAX_NUMBER_LENGTH = 14;

    public function __construct(
        private TransporterContract $transporter,
        private string $businessAccountId,
    ) {}

    /**
     * Adds a number to the business account, and returns its phone number ID.
     *
     * @param  string  $countryCode  the calling code, such as `256`
     * @param  string  $phoneNumber  the national number, without the calling code
     */
    public function add(string $countryCode, string $phoneNumber, string $verifiedName): string
    {
        $data = $this->transporter->request(Payload::post($this->businessAccountId.'/phone_numbers', [
            'cc' => Guard::digits($countryCode, 1, 3, 'country calling code'),
            'phone_number' => Guard::digits($phoneNumber, self::MIN_NUMBER_LENGTH, self::MAX_NUMBER_LENGTH, 'phone number'),
            'verified_name' => Guard::filled($verifiedName, 'verified name'),
        ]));

        return Data::id($data, 'id') ?? throw UnexpectedResponse::missing('phone number ID', $data);
    }

    /**
     * @return Page<PhoneNumberInfo>
     */
    public function list(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        return (new PhoneNumbers($this->transporter, $this->businessAccountId))->list($limit, $after, $before);
    }
}

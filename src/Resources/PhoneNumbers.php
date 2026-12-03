<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PhoneNumbersContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\PhoneNumberInfo;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * The phone numbers of a WhatsApp Business Account.
 */
final readonly class PhoneNumbers implements PhoneNumbersContract
{
    public const MAX_PAGE_SIZE = 100;

    public function __construct(
        private TransporterContract $transporter,
        private string $businessAccountId,
    ) {}

    /**
     * @return Page<PhoneNumberInfo>
     */
    public function list(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, self::MAX_PAGE_SIZE, 'page size');

        $data = $this->transporter->request(Payload::get(
            $this->businessAccountId.'/phone_numbers',
            ['fields' => PhoneNumberInfo::FIELDS, ...Page::query($limit, $after, $before)],
        ));

        return Page::from($data, Data::objects($data, 'data'), PhoneNumberInfo::from(...));
    }
}

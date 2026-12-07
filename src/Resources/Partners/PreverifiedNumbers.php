<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources\Partners;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PreverifiedNumbersContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\CodeMethod;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\CodeVerificationStatus;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\BusinessReference;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\PreverifiedNumber;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;
use SensitiveParameter;

/**
 * A business portfolio's pool of pre-verified phone numbers, which customers claim in
 * Embedded Signup. A number added to the pool must be verified within 30 days. A verification
 * lasts 90 days, and a number can be verified again from 45 days before it expires. A claimed
 * number must be registered within 90 days of its verification.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/embedded-signup/pre-verified-numbers
 */
final readonly class PreverifiedNumbers implements PreverifiedNumbersContract
{
    public const MAX_PER_PAGE = 100;

    public function __construct(
        private TransporterContract $transporter,
        private string $businessId,
    ) {}

    /**
     * Adds a number to the pool, and returns its pre-verified number ID.
     *
     * @param  string  $phoneNumber  in E.164 form, or formatted, such as `+1 (631) 555-1000`
     */
    public function add(string $phoneNumber): string
    {
        $data = $this->transporter->request(Payload::post($this->businessId.'/add_phone_numbers', [
            'phone_number' => Guard::filled($phoneNumber, 'phone number'),
        ]));

        return Data::id($data, 'id') ?? throw UnexpectedResponse::missing('pre-verified number ID', $data);
    }

    /**
     * @return Page<PreverifiedNumber>
     */
    public function list(?CodeVerificationStatus $status = null, ?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, self::MAX_PER_PAGE, 'page size');

        $data = $this->transporter->request(Payload::get($this->businessId.'/preverified_numbers', array_filter([
            'fields' => PreverifiedNumber::FIELDS,
            'code_verification_status' => $status?->value,
            ...Page::query($limit, $after, $before),
        ], static fn (int|string|null $value): bool => $value !== null)));

        return Page::from($data, Data::objects($data, 'data'), PreverifiedNumber::from(...));
    }

    public function retrieve(string $id): PreverifiedNumber
    {
        $data = $this->transporter->request(Payload::get(Guard::filled($id, 'pre-verified number ID'), ['fields' => PreverifiedNumber::FIELDS]));

        return PreverifiedNumber::from($data) ?? throw UnexpectedResponse::missing('pre-verified number ID', $data);
    }

    /**
     * @param  string  $language  a language code such as `en` or `en_US`
     */
    public function requestCode(string $id, CodeMethod $method, string $language): void
    {
        $this->transporter->request(Payload::post(Guard::filled($id, 'pre-verified number ID').'/request_code', query: [
            'code_method' => $method->value,
            'language' => Guard::filled($language, 'language'),
        ]));
    }

    public function verifyCode(string $id, #[SensitiveParameter] string $code): void
    {
        $this->transporter->request(Payload::post(Guard::filled($id, 'pre-verified number ID').'/verify_code', [
            'code' => Guard::sixDigits($code, 'verification code'),
        ]));
    }

    public function delete(string $id): void
    {
        $this->transporter->request(Payload::delete(Guard::filled($id, 'pre-verified number ID')));
    }

    /**
     * The partner businesses a number is shared with.
     *
     * @return Page<BusinessReference>
     */
    public function partners(string $id, ?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, self::MAX_PER_PAGE, 'page size');

        $data = $this->transporter->request(Payload::get(Guard::filled($id, 'pre-verified number ID').'/partners', [
            'fields' => 'id,name',
            ...Page::query($limit, $after, $before),
        ]));

        return Page::from($data, Data::objects($data, 'data'), BusinessReference::from(...));
    }

    public function share(string $id, string $partnerBusinessId): void
    {
        $this->transporter->request(Payload::post($this->businessId.'/share_preverified_numbers', query: $this->sharing($id, $partnerBusinessId)));
    }

    public function unshare(string $id, string $partnerBusinessId): void
    {
        $this->transporter->request(Payload::delete($this->businessId.'/share_preverified_numbers', $this->sharing($id, $partnerBusinessId)));
    }

    /**
     * @return array<string, string>
     */
    private function sharing(string $id, string $partnerBusinessId): array
    {
        return [
            'partner_business_id' => Guard::filled($partnerBusinessId, 'partner business ID'),
            'preverified_id' => Guard::filled($id, 'pre-verified number ID'),
        ];
    }
}

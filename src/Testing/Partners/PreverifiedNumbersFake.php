<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing\Partners;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PreverifiedNumbersContract;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\CodeMethod;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\CodeVerificationStatus;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\PreverifiedNumbers;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\BusinessReference;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\PreverifiedNumber;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Testing\FakeErrors;
use SensitiveParameter;

/**
 * A pool of pre-verified numbers kept in memory. Verification codes are `123456`, a
 * verification lasts 90 days, and a verified number can be verified again only within 45 days
 * of expiring, as Meta's are. {@see expire()} ends a verification early.
 */
final class PreverifiedNumbersFake implements PreverifiedNumbersContract
{
    public const CODE = '123456';

    private const VALID_DAYS = 90;

    private const REVERIFY_DAYS = 45;

    /** @var array<string, PreverifiedNumber> */
    private array $numbers = [];

    /** @var array<string, true> */
    private array $codesRequested = [];

    /** @var array<string, array<string, BusinessReference>> */
    private array $partners = [];

    private int $added = 0;

    public function add(string $phoneNumber): string
    {
        Guard::filled($phoneNumber, 'phone number');

        foreach ($this->numbers as $number) {
            if ($number->phoneNumber === $phoneNumber) {
                throw FakeErrors::invalidParameter("{$phoneNumber} is already in the pool.");
            }
        }

        $id = sprintf('9%014d', ++$this->added);
        $this->numbers[$id] = new PreverifiedNumber($id, $phoneNumber, CodeVerificationStatus::NotVerified->value);

        return $id;
    }

    /**
     * @return Page<PreverifiedNumber>
     */
    public function list(?CodeVerificationStatus $status = null, ?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, PreverifiedNumbers::MAX_PER_PAGE, 'page size');

        $numbers = array_filter($this->numbers, static fn (PreverifiedNumber $number): bool => ! $status instanceof CodeVerificationStatus || $number->status() === $status);

        return new Page(array_values($numbers), null, null, false);
    }

    public function retrieve(string $id): PreverifiedNumber
    {
        return $this->numbers[Guard::filled($id, 'pre-verified number ID')] ?? throw FakeErrors::unknownObject($id);
    }

    public function requestCode(string $id, CodeMethod $method, string $language): void
    {
        Guard::filled($language, 'language');
        $number = $this->retrieve($id);

        if ($number->status() === CodeVerificationStatus::Verified && $number->expiresAt > new DateTimeImmutable('+'.self::REVERIFY_DAYS.' days')) {
            throw FakeErrors::invalidParameter('The number can be verified again only within '.self::REVERIFY_DAYS.' days of its verification expiring.');
        }

        $this->codesRequested[$id] = true;
    }

    public function verifyCode(string $id, #[SensitiveParameter] string $code): void
    {
        Guard::sixDigits($code, 'verification code');
        $number = $this->retrieve($id);

        if (! isset($this->codesRequested[$id]) || $code !== self::CODE) {
            throw FakeErrors::invalidParameter('The verification code is incorrect.');
        }

        unset($this->codesRequested[$id]);
        $now = new DateTimeImmutable;

        $this->numbers[$id] = new PreverifiedNumber($id, $number->phoneNumber, CodeVerificationStatus::Verified->value, $now, $now->modify('+'.self::VALID_DAYS.' days'));
    }

    public function delete(string $id): void
    {
        $this->retrieve($id);

        unset($this->numbers[$id], $this->partners[$id], $this->codesRequested[$id]);
    }

    /**
     * @return Page<BusinessReference>
     */
    public function partners(string $id, ?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, PreverifiedNumbers::MAX_PER_PAGE, 'page size');
        $this->retrieve($id);

        return new Page(array_values($this->partners[$id] ?? []), null, null, false);
    }

    public function share(string $id, string $partnerBusinessId): void
    {
        $this->retrieve($id);

        $this->partners[$id][$partnerBusinessId] = new BusinessReference(Guard::filled($partnerBusinessId, 'partner business ID'));
    }

    public function unshare(string $id, string $partnerBusinessId): void
    {
        $this->retrieve($id);

        unset($this->partners[$id][$partnerBusinessId]);
    }

    public function expire(string $id): void
    {
        $number = $this->retrieve($id);

        $this->numbers[$id] = new PreverifiedNumber($id, $number->phoneNumber, CodeVerificationStatus::Expired->value, $number->verifiedAt, new DateTimeImmutable);
    }
}

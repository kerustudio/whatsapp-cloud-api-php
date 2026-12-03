<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Contacts;

use DateTimeInterface;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * A contact card. Only the formatted name is required. A phone with a WhatsApp ID shows
 * Message and Save buttons; without one, WhatsApp offers to invite the contact.
 */
final class Contact
{
    /** @var array<string, string> */
    private array $name;

    /** @var list<array<string, string>> */
    private array $phones = [];

    /** @var list<array<string, string>> */
    private array $emails = [];

    /** @var list<array<string, string>> */
    private array $urls = [];

    /** @var list<Address> */
    private array $addresses = [];

    /** @var array<string, string> */
    private array $organization = [];

    private ?string $birthday = null;

    private function __construct(string $formattedName)
    {
        $this->name = ['formatted_name' => Assert::filled($formattedName, 'contact name')];
    }

    public static function named(string $formattedName): self
    {
        return new self($formattedName);
    }

    public function name(
        ?string $first = null,
        ?string $last = null,
        ?string $middle = null,
        ?string $prefix = null,
        ?string $suffix = null,
    ): self {
        $contact = clone $this;
        $contact->name = [...$this->name, ...$this->filled([
            'first_name' => $first,
            'last_name' => $last,
            'middle_name' => $middle,
            'prefix' => $prefix,
            'suffix' => $suffix,
        ])];

        return $contact;
    }

    public function phone(string $phone, ?string $type = null, ?string $waId = null): self
    {
        $contact = clone $this;
        $contact->phones[] = $this->filled(['phone' => Assert::filled($phone, 'contact phone'), 'type' => $type, 'wa_id' => $waId]);

        return $contact;
    }

    public function email(string $email, ?string $type = null): self
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw InvalidMessage::invalid('contact email', "[{$email}] is not an email address");
        }

        $contact = clone $this;
        $contact->emails[] = $this->filled(['email' => $email, 'type' => $type]);

        return $contact;
    }

    public function url(string $url, ?string $type = null): self
    {
        $contact = clone $this;
        $contact->urls[] = $this->filled(['url' => Assert::url($url, 'contact URL'), 'type' => $type]);

        return $contact;
    }

    public function address(Address $address): self
    {
        $contact = clone $this;
        $contact->addresses[] = $address;

        return $contact;
    }

    public function organization(?string $company = null, ?string $department = null, ?string $title = null): self
    {
        $contact = clone $this;
        $contact->organization = $this->filled(['company' => $company, 'department' => $department, 'title' => $title]);

        return $contact;
    }

    /**
     * A date, or a string in Meta's YYYY-MM-DD format.
     */
    public function birthday(DateTimeInterface|string $birthday): self
    {
        if (is_string($birthday) && ! $this->isDate($birthday)) {
            throw InvalidMessage::invalid('contact birthday', "[{$birthday}] is not a YYYY-MM-DD date");
        }

        $contact = clone $this;
        $contact->birthday = $birthday instanceof DateTimeInterface ? $birthday->format('Y-m-d') : $birthday;

        return $contact;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'addresses' => array_map(static fn (Address $address): array => $address->toArray(), $this->addresses),
            'birthday' => $this->birthday,
            'emails' => $this->emails,
            'name' => $this->name,
            'org' => $this->organization,
            'phones' => $this->phones,
            'urls' => $this->urls,
        ], static fn (array|string|null $value): bool => $value !== null && $value !== []);
    }

    private function isDate(string $value): bool
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts) !== 1) {
            return false;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    /**
     * @param  array<string, string|null>  $fields
     * @return array<string, string>
     */
    private function filled(array $fields): array
    {
        return array_filter($fields, static fn (?string $value): bool => $value !== null);
    }
}

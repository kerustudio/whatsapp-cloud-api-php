<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\PhoneNumbers;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * Changes to a phone number's business profile, checked against Meta's limits. Only the
 * fields set are sent.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/business-phone-numbers/business-profiles
 */
final readonly class BusinessProfileUpdate
{
    public const MAX_ABOUT_LENGTH = 139;

    public const MAX_ADDRESS_LENGTH = 256;

    public const MAX_DESCRIPTION_LENGTH = 512;

    public const MAX_EMAIL_LENGTH = 128;

    public const MAX_WEBSITES = 2;

    public const MAX_WEBSITE_LENGTH = 256;

    /**
     * @param  array<string, mixed>  $fields
     */
    private function __construct(private array $fields = []) {}

    public static function make(): self
    {
        return new self;
    }

    /**
     * The text under the profile picture: 1 to 139 characters, no Markdown.
     */
    public function about(string $about): self
    {
        return $this->with('about', Guard::text($about, self::MAX_ABOUT_LENGTH, 'about text'));
    }

    public function address(string $address): self
    {
        return $this->with('address', Guard::text($address, self::MAX_ADDRESS_LENGTH, 'address'));
    }

    public function description(string $description): self
    {
        return $this->with('description', Guard::text($description, self::MAX_DESCRIPTION_LENGTH, 'description'));
    }

    public function email(string $email): self
    {
        Guard::text($email, self::MAX_EMAIL_LENGTH, 'email');

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw InvalidRequest::invalid("email [{$email}]", 'is not a valid email address');
        }

        return $this->with('email', $email);
    }

    /**
     * The business category, or null to clear it.
     */
    public function vertical(?BusinessVertical $vertical): self
    {
        return $this->with('vertical', $vertical instanceof BusinessVertical ? $vertical->value : '');
    }

    /**
     * Up to two http or https URLs of up to 256 characters, such as a website or Instagram.
     */
    public function websites(string ...$websites): self
    {
        Guard::count($websites, 1, self::MAX_WEBSITES, 'websites');

        foreach ($websites as $website) {
            Guard::text($website, self::MAX_WEBSITE_LENGTH, 'website');

            if (filter_var($website, FILTER_VALIDATE_URL) === false || preg_match('#^https?://#', $website) !== 1) {
                throw InvalidRequest::invalid("website [{$website}]", 'must be an http or https URL');
            }
        }

        return $this->with('websites', array_values($websites));
    }

    /**
     * A new profile picture, by the handle the Resumable Upload API returned for it.
     */
    public function profilePicture(string $handle): self
    {
        return $this->with('profile_picture_handle', Guard::filled($handle, 'profile picture handle'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        if ($this->fields === []) {
            throw InvalidRequest::invalid('business profile update', 'changes nothing');
        }

        return ['messaging_product' => 'whatsapp', ...$this->fields];
    }

    private function with(string $field, mixed $value): self
    {
        return new self([...$this->fields, $field => $value]);
    }
}

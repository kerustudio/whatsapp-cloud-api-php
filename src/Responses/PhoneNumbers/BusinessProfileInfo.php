<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers;

use KeruStudio\WhatsAppCloudApi\PhoneNumbers\BusinessVertical;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The profile WhatsApp users see when they tap the business's name.
 */
final readonly class BusinessProfileInfo
{
    public const FIELDS = 'about,address,description,email,profile_picture_url,websites,vertical';

    /**
     * @param  list<string>  $websites
     */
    public function __construct(
        public ?string $about,
        public ?string $address,
        public ?string $description,
        public ?string $email,
        public ?string $profilePictureUrl,
        public array $websites,
        public ?string $verticalValue,
    ) {}

    /**
     * @param  array<string, mixed>  $data  one profile, as found in Meta's `data` list
     */
    public static function from(array $data): self
    {
        $websites = $data['websites'] ?? [];

        return new self(
            Data::string($data, 'about'),
            Data::string($data, 'address'),
            Data::string($data, 'description'),
            Data::string($data, 'email'),
            Data::string($data, 'profile_picture_url'),
            is_array($websites) ? array_values(array_filter($websites, is_string(...))) : [],
            Data::string($data, 'vertical'),
        );
    }

    public function vertical(): ?BusinessVertical
    {
        return BusinessVertical::tryFrom($this->verticalValue ?? '');
    }
}

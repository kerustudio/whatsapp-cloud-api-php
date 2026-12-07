<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\QrCodes;

use KeruStudio\WhatsAppCloudApi\QrCodes\QrImageFormat;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A QR code and short link that open a chat with the business phone number, with a prefilled
 * message. The image URL is present when an image format was requested.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/qr-codes
 */
final readonly class QrCode
{
    public function __construct(
        public string $code,
        public string $prefilledMessage,
        public string $deepLinkUrl,
        public ?string $imageUrl = null,
    ) {}

    /**
     * The fields to request, with the image URL in the format given.
     */
    public static function fields(?QrImageFormat $image): string
    {
        $fields = 'code,prefilled_message,deep_link_url';

        return $image instanceof QrImageFormat ? $fields.",qr_image_url.format({$image->value})" : $fields;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $code = Data::string($data, 'code');
        $prefilledMessage = Data::string($data, 'prefilled_message');
        $deepLinkUrl = Data::string($data, 'deep_link_url');

        if ($code === null || $prefilledMessage === null || $deepLinkUrl === null) {
            return null;
        }

        return new self($code, $prefilledMessage, $deepLinkUrl, Data::string($data, 'qr_image_url'));
    }
}

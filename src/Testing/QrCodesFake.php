<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\QrCodesContract;
use KeruStudio\WhatsAppCloudApi\QrCodes\QrImageFormat;
use KeruStudio\WhatsAppCloudApi\Resources\QrCodes;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\QrCodes\QrCode;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * Keeps QR codes in memory, with 14-character codes, short links and image URLs shaped like
 * Meta's. Codes past the 2,000 a number may have are refused.
 */
final class QrCodesFake implements QrCodesContract
{
    /** @var array<string, QrCode> */
    private array $codes = [];

    private int $created = 0;

    public function create(string $prefilledMessage, ?QrImageFormat $image = null): QrCode
    {
        $message = Guard::text($prefilledMessage, QrCodes::MAX_MESSAGE_LENGTH, 'prefilled message');

        if (count($this->codes) >= QrCodes::MAX_CODES) {
            throw FakeErrors::invalidParameter('The phone number already has the most QR codes allowed.');
        }

        $code = sprintf('FAKEQR%08d', ++$this->created);
        $this->codes[$code] = new QrCode($code, $message, "https://wa.me/message/{$code}");

        return $this->withImage($this->codes[$code], $image);
    }

    public function update(string $code, string $prefilledMessage): QrCode
    {
        $message = Guard::text($prefilledMessage, QrCodes::MAX_MESSAGE_LENGTH, 'prefilled message');
        $existing = $this->find($code);

        return $this->codes[$code] = new QrCode($existing->code, $message, $existing->deepLinkUrl);
    }

    public function retrieve(string $code, ?QrImageFormat $image = null): QrCode
    {
        return $this->withImage($this->find($code), $image);
    }

    /**
     * @return Page<QrCode>
     */
    public function list(?QrImageFormat $image = null, ?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, QrCodes::MAX_PER_PAGE, 'page size');

        $codes = array_map(fn (QrCode $code): QrCode => $this->withImage($code, $image), array_values($this->codes));

        return new Page($codes, null, null, false);
    }

    public function delete(string $code): void
    {
        $this->find($code);

        unset($this->codes[$code]);
    }

    private function find(string $code): QrCode
    {
        return $this->codes[Guard::filled($code, 'QR code')] ?? throw FakeErrors::unknownObject($code);
    }

    private function withImage(QrCode $code, ?QrImageFormat $image): QrCode
    {
        if (! $image instanceof QrImageFormat) {
            return $code;
        }

        $imageUrl = "https://scontent.whatsapp.net/qr/{$code->code}.".strtolower($image->value);

        return new QrCode($code->code, $code->prefilledMessage, $code->deepLinkUrl, $imageUrl);
    }
}

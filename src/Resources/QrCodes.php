<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\QrCodesContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\QrCodes\QrImageFormat;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\QrCodes\QrCode;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * The business phone number's message QR codes. A number has up to 2,000 codes, and each
 * prefilled message is at most 140 characters. Deleting a code makes its QR image and short
 * link stop working.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/qr-codes
 */
final readonly class QrCodes implements QrCodesContract
{
    public const MAX_MESSAGE_LENGTH = 140;

    public const MAX_CODES = 2000;

    public const MAX_PER_PAGE = 25;

    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
    ) {}

    public function create(string $prefilledMessage, ?QrImageFormat $image = null): QrCode
    {
        $body = ['prefilled_message' => $this->message($prefilledMessage)];

        if ($image instanceof QrImageFormat) {
            $body['generate_qr_image'] = $image->value;
        }

        return $this->read($this->transporter->request(Payload::post($this->path(), $body)));
    }

    /**
     * Changes the code's prefilled message. Its QR image and short link stay the same.
     */
    public function update(string $code, string $prefilledMessage): QrCode
    {
        return $this->read($this->transporter->request(Payload::post($this->path(), [
            'code' => Guard::filled($code, 'QR code'),
            'prefilled_message' => $this->message($prefilledMessage),
        ])));
    }

    public function retrieve(string $code, ?QrImageFormat $image = null): QrCode
    {
        $data = $this->transporter->request(Payload::get($this->path().'/'.Guard::filled($code, 'QR code'), ['fields' => QrCode::fields($image)]));

        return QrCode::from(Data::objects($data, 'data')[0] ?? []) ?? throw UnexpectedResponse::missing('QR code', $data);
    }

    /**
     * @return Page<QrCode>
     */
    public function list(?QrImageFormat $image = null, ?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, self::MAX_PER_PAGE, 'page size');

        $data = $this->transporter->request(Payload::get($this->path(), ['fields' => QrCode::fields($image), ...Page::query($limit, $after, $before)]));

        return Page::from($data, Data::objects($data, 'data'), QrCode::from(...));
    }

    public function delete(string $code): void
    {
        $this->transporter->request(Payload::delete($this->path().'/'.Guard::filled($code, 'QR code')));
    }

    private function message(string $prefilledMessage): string
    {
        return Guard::text($prefilledMessage, self::MAX_MESSAGE_LENGTH, 'prefilled message');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function read(array $data): QrCode
    {
        return QrCode::from($data) ?? throw UnexpectedResponse::missing('code', $data);
    }

    private function path(): string
    {
        return $this->phoneNumberId.'/message_qrdls';
    }
}

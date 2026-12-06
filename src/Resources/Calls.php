<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Calling\Recording;
use KeruStudio\WhatsAppCloudApi\Calling\Sdp;
use KeruStudio\WhatsAppCloudApi\Calling\Transcription;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\CallsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\Recipient;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Responses\Calling\CallStarted;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * Places, answers and ends the phone number's calls by exchanging SDP with WhatsApp. The
 * messaging account ID is needed only when the token reaches several on the number.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/calling/user-initiated-calls
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/calling/business-initiated-calls
 */
final readonly class Calls implements CallsContract
{
    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
    ) {}

    /**
     * Calls a user who gave permission. The callback data is returned in the call's webhooks.
     */
    public function connect(
        User|Bsuid|string $user,
        Sdp $offer,
        ?Recording $recording = null,
        ?Transcription $transcription = null,
        ?string $callbackData = null,
        ?string $messagingAccountId = null,
    ): CallStarted {
        $recipient = array_intersect_key(Recipient::from($user)->toArray(), ['to' => true, 'recipient' => true]);

        return CallStarted::from($this->send('connect', [
            ...$recipient,
            'session' => $offer->toArray(),
            'recording' => $recording?->toArray(),
            'transcription' => $transcription?->toArray(),
            'biz_opaque_callback_data' => $callbackData,
        ], $messagingAccountId));
    }

    /**
     * Connects the media before accepting, so the call starts without delay.
     */
    public function preAccept(string $callId, Sdp $answer, ?string $messagingAccountId = null): void
    {
        $this->send('pre_accept', ['call_id' => Guard::filled($callId, 'call ID'), 'session' => $answer->toArray()], $messagingAccountId);
    }

    /**
     * Answers a user's call. The callback data is returned in its terminate webhook.
     */
    public function accept(
        string $callId,
        Sdp $answer,
        ?Recording $recording = null,
        ?Transcription $transcription = null,
        ?string $callbackData = null,
        ?string $messagingAccountId = null,
    ): void {
        $this->send('accept', [
            'call_id' => Guard::filled($callId, 'call ID'),
            'session' => $answer->toArray(),
            'recording' => $recording?->toArray(),
            'transcription' => $transcription?->toArray(),
            'biz_opaque_callback_data' => $callbackData,
        ], $messagingAccountId);
    }

    public function reject(string $callId, ?string $messagingAccountId = null): void
    {
        $this->send('reject', ['call_id' => Guard::filled($callId, 'call ID')], $messagingAccountId);
    }

    /**
     * Ends a call in progress, whoever placed it.
     */
    public function terminate(string $callId, ?string $messagingAccountId = null): void
    {
        $this->send('terminate', ['call_id' => Guard::filled($callId, 'call ID')], $messagingAccountId);
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private function send(string $action, array $fields, ?string $messagingAccountId): array
    {
        $body = array_filter([
            'messaging_product' => 'whatsapp',
            ...$fields,
            'action' => $action,
            'messaging_account_id' => $messagingAccountId,
        ], static fn (mixed $value): bool => $value !== null);

        return $this->transporter->request(Payload::post($this->phoneNumberId.'/calls', $body));
    }
}

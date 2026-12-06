<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Calls;

use KeruStudio\WhatsAppCloudApi\Calling\CallDirection;
use KeruStudio\WhatsAppCloudApi\Calling\CallOutcome;
use KeruStudio\WhatsAppCloudApi\Calling\CallStatus;
use KeruStudio\WhatsAppCloudApi\Calling\Sdp;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Identities;
use KeruStudio\WhatsAppCloudApi\Webhooks\ContactProfile;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\ReceivedMedia;

/**
 * Builds call events from a `calls` change, with the user's name and username from its
 * `contacts`.
 *
 * @internal
 */
final readonly class CallEventFactory
{
    /**
     * @param  list<ContactProfile>  $contacts
     * @param  list<ReportedError>  $errors  the change's errors, which belong to its terminate events
     */
    public function __construct(
        private array $contacts,
        private array $errors,
    ) {}

    /**
     * @param  array<string, mixed>  $call
     */
    public function event(array $call): ?CallEvent
    {
        $id = Data::string($call, 'id');

        if ($id === null) {
            return null;
        }

        $direction = CallDirection::tryFrom(Data::string($call, 'direction') ?? '');
        $user = $this->user($call, $this->userSide($call, $direction));
        $at = Data::time($call, 'timestamp');

        return match (Data::string($call, 'event')) {
            CallConnected::EVENT => new CallConnected(
                $id, $user, $direction, $at, $call,
                Sdp::from(Data::object($call, 'session')),
                Data::string($call, 'cta_payload'),
                Data::string($call, 'deeplink_payload'),
            ),
            CallCreated::EVENT => new CallCreated($id, $user, $direction, $at, $call),
            CallTerminated::EVENT => new CallTerminated(
                $id, $user, $direction, $at, $call,
                CallOutcome::tryFrom(strtoupper(Data::string($call, 'status') ?? '')),
                Data::time($call, 'start_time'),
                Data::time($call, 'end_time'),
                Data::int($call, 'duration'),
                Data::string($call, 'biz_opaque_callback_data'),
                Data::string($call, 'cta_payload'),
                Data::string($call, 'deeplink_payload'),
                $this->errors,
            ),
            CallRecordingAvailable::EVENT => new CallRecordingAvailable($id, $user, $at, $call, ReceivedMedia::from(Data::object(Data::object($call, 'call_recording'), 'audio'))),
            CallTranscriptionAvailable::EVENT => new CallTranscriptionAvailable($id, $user, $at, $call, ReceivedMedia::from(Data::object(Data::object($call, 'call_transcript'), 'document'))),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $status  a status of type `call`
     */
    public function status(array $status): ?CallStatusUpdate
    {
        $id = Data::string($status, 'id');
        $callStatus = CallStatus::tryFrom(strtoupper(Data::string($status, 'status') ?? ''));

        if ($id === null || ! $callStatus instanceof CallStatus || Data::string($status, 'type') !== CallStatusUpdate::TYPE) {
            return null;
        }

        return new CallStatusUpdate($id, $this->user($status, 'recipient', 'recipient_id'), Data::time($status, 'timestamp'), $status, $callStatus, Data::string($status, 'biz_opaque_callback_data'));
    }

    /**
     * The side the user is on: `to` for calls you placed and `from` for theirs. Events without
     * a direction, such as recordings, carry the user's ID on their side.
     *
     * @param  array<string, mixed>  $call
     */
    private function userSide(array $call, ?CallDirection $direction): string
    {
        return match ($direction) {
            CallDirection::BusinessInitiated => 'to',
            CallDirection::UserInitiated => 'from',
            null => Data::string($call, 'to_user_id') === null ? 'from' : 'to',
        };
    }

    /**
     * The user from the `to` or `from` side's fields, with their profile from `contacts`.
     *
     * @param  array<string, mixed>  $data
     */
    private function user(array $data, string $side, ?string $phoneKey = null): ?User
    {
        $phone = Identities::phone(Data::string($data, $phoneKey ?? $side));
        $userId = Data::string($data, "{$side}_user_id");
        $profile = $this->profile($phone, Bsuid::tryFrom($userId))?->user;

        return Identities::user(
            $phone ?? $profile?->phone,
            $userId ?? $profile?->userId?->value,
            Data::string($data, "{$side}_parent_user_id") ?? $profile?->parentUserId?->value,
            $profile?->username,
            $profile?->name,
        );
    }

    private function profile(?string $phone, ?Bsuid $userId): ?ContactProfile
    {
        foreach ($this->contacts as $contact) {
            if ($contact->matches($phone, $userId)) {
                return $contact;
            }
        }

        return null;
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Calling\Recording;
use KeruStudio\WhatsAppCloudApi\Calling\Sdp;
use KeruStudio\WhatsAppCloudApi\Calling\Transcription;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Responses\Calling\CallStarted;

interface CallsContract
{
    public function connect(
        User|Bsuid|string $user,
        Sdp $offer,
        ?Recording $recording = null,
        ?Transcription $transcription = null,
        ?string $callbackData = null,
        ?string $messagingAccountId = null,
    ): CallStarted;

    public function preAccept(string $callId, Sdp $answer, ?string $messagingAccountId = null): void;

    public function accept(
        string $callId,
        Sdp $answer,
        ?Recording $recording = null,
        ?Transcription $transcription = null,
        ?string $callbackData = null,
        ?string $messagingAccountId = null,
    ): void;

    public function reject(string $callId, ?string $messagingAccountId = null): void;

    public function terminate(string $callId, ?string $messagingAccountId = null): void;
}

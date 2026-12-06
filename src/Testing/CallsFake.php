<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use Closure;
use KeruStudio\WhatsAppCloudApi\Calling\Recording;
use KeruStudio\WhatsAppCloudApi\Calling\Sdp;
use KeruStudio\WhatsAppCloudApi\Calling\Transcription;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\CallsContract;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\Recipient;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Responses\Calling\CallStarted;
use PHPUnit\Framework\Assert;
use Throwable;

/**
 * Records call signalling instead of sending it. Placed calls get IDs `wacid.fake-1` and on.
 *
 * @phpstan-type CallAction array{action: string, callId: string, to: ?string, sdp: ?Sdp, recording: ?Recording, transcription: ?Transcription, callbackData: ?string}
 */
final class CallsFake implements CallsContract
{
    /** @var list<CallAction> */
    private array $actions = [];

    /** @var list<Throwable> */
    private array $failures = [];

    /**
     * Makes the next call action throw, such as Meta refusing a user without permission.
     */
    public function failWith(Throwable $failure): self
    {
        $this->failures[] = $failure;

        return $this;
    }

    public function connect(
        User|Bsuid|string $user,
        Sdp $offer,
        ?Recording $recording = null,
        ?Transcription $transcription = null,
        ?string $callbackData = null,
        ?string $messagingAccountId = null,
    ): CallStarted {
        $this->throwIfFailing();
        $callId = 'wacid.fake-'.(count(array_filter($this->actions, static fn (array $action): bool => $action['action'] === 'connect')) + 1);
        $this->record('connect', $callId, $offer, $recording, $transcription, $callbackData, $this->key($user));

        return new CallStarted($callId);
    }

    public function preAccept(string $callId, Sdp $answer, ?string $messagingAccountId = null): void
    {
        $this->throwIfFailing();
        $this->record('pre_accept', $callId, $answer);
    }

    public function accept(
        string $callId,
        Sdp $answer,
        ?Recording $recording = null,
        ?Transcription $transcription = null,
        ?string $callbackData = null,
        ?string $messagingAccountId = null,
    ): void {
        $this->throwIfFailing();
        $this->record('accept', $callId, $answer, $recording, $transcription, $callbackData);
    }

    public function reject(string $callId, ?string $messagingAccountId = null): void
    {
        $this->throwIfFailing();
        $this->record('reject', $callId);
    }

    public function terminate(string $callId, ?string $messagingAccountId = null): void
    {
        $this->throwIfFailing();
        $this->record('terminate', $callId);
    }

    /**
     * Every action taken, in order.
     *
     * @return list<CallAction>
     */
    public function actions(): array
    {
        return $this->actions;
    }

    /**
     * @param  (Closure(CallAction): bool)|null  $callback
     */
    public function assertCalled(User|Bsuid|string $user, ?Closure $callback = null): void
    {
        $to = $this->key($user);

        $this->assertTaken('connect', static fn (array $action): bool => $action['to'] === $to && (! $callback instanceof Closure || $callback($action)), "No call was placed to [{$to}].");
    }

    public function assertNotCalled(User|Bsuid|string $user): void
    {
        $to = $this->key($user);
        $calls = array_filter($this->actions, static fn (array $action): bool => $action['action'] === 'connect' && $action['to'] === $to);

        Assert::assertEmpty($calls, "A call was placed to [{$to}].");
    }

    public function assertPreAccepted(string $callId): void
    {
        $this->assertTaken('pre_accept', static fn (array $action): bool => $action['callId'] === $callId, "Call [{$callId}] was not pre-accepted.");
    }

    /**
     * @param  (Closure(CallAction): bool)|null  $callback
     */
    public function assertAccepted(string $callId, ?Closure $callback = null): void
    {
        $this->assertTaken('accept', static fn (array $action): bool => $action['callId'] === $callId && (! $callback instanceof Closure || $callback($action)), "Call [{$callId}] was not accepted.");
    }

    public function assertRejected(string $callId): void
    {
        $this->assertTaken('reject', static fn (array $action): bool => $action['callId'] === $callId, "Call [{$callId}] was not rejected.");
    }

    public function assertTerminated(string $callId): void
    {
        $this->assertTaken('terminate', static fn (array $action): bool => $action['callId'] === $callId, "Call [{$callId}] was not terminated.");
    }

    public function assertNothingCalled(): void
    {
        Assert::assertSame([], $this->actions, 'Calls were placed or answered.');
    }

    /**
     * @param  Closure(CallAction): bool  $matches
     */
    private function assertTaken(string $action, Closure $matches, string $message): void
    {
        $taken = array_filter($this->actions, static fn (array $taken): bool => $taken['action'] === $action && $matches($taken));

        Assert::assertNotEmpty($taken, $message);
    }

    private function record(
        string $action,
        string $callId,
        ?Sdp $sdp = null,
        ?Recording $recording = null,
        ?Transcription $transcription = null,
        ?string $callbackData = null,
        ?string $to = null,
    ): void {
        $this->actions[] = [
            'action' => $action,
            'callId' => $callId,
            'to' => $to,
            'sdp' => $sdp,
            'recording' => $recording,
            'transcription' => $transcription,
            'callbackData' => $callbackData,
        ];
    }

    private function throwIfFailing(): void
    {
        if ($this->failures !== []) {
            throw array_shift($this->failures);
        }
    }

    private function key(User|Bsuid|string $user): string
    {
        $recipient = Recipient::from($user);

        return $recipient->to ?? ($recipient->bsuid instanceof Bsuid ? $recipient->bsuid->value : '');
    }
}

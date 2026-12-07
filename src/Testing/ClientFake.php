<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use Closure;
use KeruStudio\WhatsAppCloudApi\Contracts\ClientContract;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Identity\Recipient;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Media\MediaFile;
use KeruStudio\WhatsAppCloudApi\Messages\Message;
use PHPUnit\Framework\Assert;
use Throwable;

/**
 * A client for tests: nothing leaves the process, and assertions check what was sent. It
 * implements {@see ClientContract}, so it stands in for the real client.
 */
final readonly class ClientFake implements ClientContract
{
    private MessagesFake $messages;

    private MediaFake $media;

    private GroupsFake $groups;

    private BlockedUsersFake $blockedUsers;

    private BusinessUsernamesFake $username;

    private ContactBookFake $contactBook;

    private TemplatesFake $templates;

    private TemplateGroupsFake $templateGroups;

    private UploadsFake $uploads;

    private FlowsFake $flows;

    private PhoneNumberFake $phoneNumber;

    private PhoneNumbersFake $phoneNumbers;

    private BusinessProfileFake $businessProfile;

    private CommerceSettingsFake $commerceSettings;

    private CallPermissionsFake $callPermissions;

    private CallsFake $calls;

    private CallSettingsFake $callSettings;

    private PaymentsFake $payments;

    private PaymentConfigurationsFake $paymentConfigurations;

    private AnalyticsFake $analytics;

    private MarketingMessagesFake $marketingMessages;

    private QrCodesFake $qrCodes;

    private OfficialBusinessAccountFake $officialBusinessAccount;

    private BusinessComplianceFake $complianceInfo;

    private BusinessAccountFake $businessAccount;

    private WelcomeSequencesFake $welcomeSequences;

    public function __construct(private string $phoneNumberId = '106540352242922')
    {
        $this->messages = new MessagesFake;
        $this->media = new MediaFake;
        $this->groups = new GroupsFake;
        $this->blockedUsers = new BlockedUsersFake;
        $this->username = new BusinessUsernamesFake;
        $this->contactBook = new ContactBookFake;
        $this->templates = new TemplatesFake;
        $this->templateGroups = new TemplateGroupsFake($this->templates);
        $this->uploads = new UploadsFake;
        $this->flows = new FlowsFake;
        $this->phoneNumber = new PhoneNumberFake($phoneNumberId);
        $this->phoneNumbers = new PhoneNumbersFake;
        $this->businessProfile = new BusinessProfileFake;
        $this->commerceSettings = new CommerceSettingsFake;
        $this->callPermissions = new CallPermissionsFake;
        $this->calls = new CallsFake;
        $this->callSettings = new CallSettingsFake;
        $this->payments = new PaymentsFake;
        $this->paymentConfigurations = new PaymentConfigurationsFake;
        $this->analytics = new AnalyticsFake;
        $this->marketingMessages = new MarketingMessagesFake;
        $this->qrCodes = new QrCodesFake;
        $this->officialBusinessAccount = new OfficialBusinessAccountFake;
        $this->complianceInfo = new BusinessComplianceFake;
        $this->businessAccount = new BusinessAccountFake;
        $this->welcomeSequences = new WelcomeSequencesFake;
    }

    public function messages(): MessagesFake
    {
        return $this->messages;
    }

    public function media(): MediaFake
    {
        return $this->media;
    }

    public function groups(): GroupsFake
    {
        return $this->groups;
    }

    public function blockedUsers(): BlockedUsersFake
    {
        return $this->blockedUsers;
    }

    public function username(): BusinessUsernamesFake
    {
        return $this->username;
    }

    public function contactBook(): ContactBookFake
    {
        return $this->contactBook;
    }

    public function templates(): TemplatesFake
    {
        return $this->templates;
    }

    public function templateGroups(): TemplateGroupsFake
    {
        return $this->templateGroups;
    }

    public function uploads(): UploadsFake
    {
        return $this->uploads;
    }

    public function flows(): FlowsFake
    {
        return $this->flows;
    }

    public function phoneNumber(): PhoneNumberFake
    {
        return $this->phoneNumber;
    }

    public function phoneNumbers(): PhoneNumbersFake
    {
        return $this->phoneNumbers;
    }

    public function businessProfile(): BusinessProfileFake
    {
        return $this->businessProfile;
    }

    public function commerceSettings(): CommerceSettingsFake
    {
        return $this->commerceSettings;
    }

    public function callPermissions(): CallPermissionsFake
    {
        return $this->callPermissions;
    }

    public function calls(): CallsFake
    {
        return $this->calls;
    }

    public function callSettings(): CallSettingsFake
    {
        return $this->callSettings;
    }

    public function payments(): PaymentsFake
    {
        return $this->payments;
    }

    public function paymentConfigurations(): PaymentConfigurationsFake
    {
        return $this->paymentConfigurations;
    }

    public function analytics(): AnalyticsFake
    {
        return $this->analytics;
    }

    public function marketingMessages(): MarketingMessagesFake
    {
        return $this->marketingMessages;
    }

    public function qrCodes(): QrCodesFake
    {
        return $this->qrCodes;
    }

    public function officialBusinessAccount(): OfficialBusinessAccountFake
    {
        return $this->officialBusinessAccount;
    }

    public function complianceInfo(): BusinessComplianceFake
    {
        return $this->complianceInfo;
    }

    public function businessAccount(): BusinessAccountFake
    {
        return $this->businessAccount;
    }

    public function welcomeSequences(): WelcomeSequencesFake
    {
        return $this->welcomeSequences;
    }

    public function phoneNumberId(): string
    {
        return $this->phoneNumberId;
    }

    /**
     * Adds media to look up and download, as if a user had sent it.
     */
    public function withMedia(string $mediaId, string $contents, string $mimeType): self
    {
        $this->media->add($mediaId, $contents, $mimeType);

        return $this;
    }

    /**
     * Makes the next send or mark-as-read throw.
     */
    public function failNextWith(Throwable $failure): self
    {
        $this->messages->failWith($failure);

        return $this;
    }

    /**
     * Messages sent, optionally only those of a class and matching a callback.
     *
     * @template T of Message
     *
     * @param  class-string<T>|null  $class
     * @param  (Closure(T): bool)|null  $callback
     * @return list<T>
     */
    public function sent(?string $class = null, ?Closure $callback = null): array
    {
        $class ??= Message::class;

        /** @var list<T> $matching */
        $matching = array_values(array_filter(
            $this->messages->sent(),
            static fn (Message $message): bool => $message instanceof $class && (! $callback instanceof Closure || $callback($message)),
        ));

        return $matching;
    }

    /**
     * @template T of Message
     *
     * @param  class-string<T>  $class
     * @param  (Closure(T): bool)|null  $callback
     */
    public function assertSent(string $class, ?Closure $callback = null): void
    {
        Assert::assertNotEmpty($this->sent($class, $callback), "No matching [{$class}] message was sent.");
    }

    /**
     * @param  class-string<Message>  $class
     */
    public function assertSentTimes(string $class, int $times): void
    {
        $count = count($this->sent($class));

        Assert::assertSame($times, $count, "[{$class}] was sent {$count} times instead of {$times}.");
    }

    /**
     * @template T of Message
     *
     * @param  class-string<T>  $class
     * @param  (Closure(T): bool)|null  $callback
     */
    public function assertNotSent(string $class, ?Closure $callback = null): void
    {
        Assert::assertEmpty($this->sent($class, $callback), "A matching [{$class}] message was sent.");
    }

    public function assertNothingSent(): void
    {
        $count = count($this->messages->sent());

        Assert::assertSame(0, $count, "{$count} messages were sent.");
    }

    /**
     * Asserts a message went to the recipient, compared the way the API addresses them.
     *
     * @param  class-string<Message>  $class
     */
    public function assertSentTo(Recipient|User|Group|Bsuid|string $recipient, string $class = Message::class): void
    {
        $expected = Recipient::from($recipient)->toArray();

        Assert::assertNotEmpty(
            $this->sent($class, static fn (Message $message): bool => $message->recipient()?->toArray() === $expected),
            sprintf('No [%s] message was sent to [%s].', $class, $expected['to'] ?? $expected['recipient'] ?? '?'),
        );
    }

    public function assertMarkedAsRead(string $messageId, ?bool $withTyping = null): void
    {
        $matching = array_filter(
            $this->messages->read(),
            static fn (array $read): bool => $read['messageId'] === $messageId && ($withTyping === null || $read['showTyping'] === $withTyping),
        );

        Assert::assertNotEmpty($matching, "Message [{$messageId}] was not marked as read".($withTyping === true ? ' with a typing indicator.' : '.'));
    }

    public function assertBlocked(User|Bsuid|string $user): void
    {
        Assert::assertTrue($this->blockedUsers->isBlocked($user), 'The user is not blocked.');
    }

    public function assertNotBlocked(User|Bsuid|string $user): void
    {
        Assert::assertFalse($this->blockedUsers->isBlocked($user), 'The user is blocked.');
    }

    /**
     * @param  (Closure(MediaFile): bool)|null  $callback
     */
    public function assertUploaded(?Closure $callback = null): void
    {
        $matching = array_filter($this->media->uploads(), static fn (MediaFile $file): bool => ! $callback instanceof Closure || $callback($file));

        Assert::assertNotEmpty($matching, 'No matching media was uploaded.');
    }
}

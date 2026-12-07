<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Partners\Signup;

use JsonException;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The session logging message Embedded Signup posts to the page that opened it, of type
 * `WA_EMBEDDED_SIGNUP`. A finished session names the customer's phone number, business
 * account and business portfolio. A cancelled one names the screen the customer left on, and
 * an error carries the message they were shown.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/embedded-signup/implementation#session-logging-message-event-listener
 */
final readonly class SignupEvent
{
    public const TYPE = 'WA_EMBEDDED_SIGNUP';

    /**
     * @param  list<string>  $businessAccountIds
     */
    public function __construct(
        public SignupEventType $type,
        public ?string $phoneNumberId = null,
        public ?string $businessAccountId = null,
        public ?string $businessId = null,
        public array $businessAccountIds = [],
        public ?string $currentStep = null,
        public ?string $errorMessage = null,
        public ?string $errorCode = null,
        public ?string $sessionId = null,
    ) {}

    /**
     * Reads the message as the page received it, decoded or as JSON. Null for any other message.
     *
     * @param  array<string, mixed>|string  $message
     */
    public static function from(array|string $message): ?self
    {
        if (is_string($message)) {
            try {
                $message = json_decode($message, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                return null;
            }

            if (! is_array($message) || array_is_list($message)) {
                return null;
            }

        }

        $type = SignupEventType::tryFrom(Data::string($message, 'event') ?? '');

        if ($type === null || Data::string($message, 'type') !== self::TYPE) {
            return null;
        }

        $data = Data::object($message, 'data');

        return new self(
            $type,
            Data::id($data, 'phone_number_id'),
            Data::id($data, 'waba_id'),
            Data::id($data, 'business_id'),
            Data::strings($data, 'waba_ids'),
            Data::string($data, 'current_step'),
            Data::string($data, 'error_message'),
            Data::id($data, 'error_code'),
            Data::string($data, 'session_id'),
        );
    }

    public function isFinished(): bool
    {
        return ! in_array($this->type, [SignupEventType::Cancel, SignupEventType::Error], true);
    }
}

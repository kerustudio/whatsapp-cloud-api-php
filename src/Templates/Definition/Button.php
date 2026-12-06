<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates\Definition;

use JsonException;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Payments\PaymentRequestType;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * One button of a template definition. Combine them with {@see Buttons}.
 */
final readonly class Button
{
    public const MAX_TEXT_LENGTH = 25;

    public const MAX_URL_LENGTH = 2000;

    public const MAX_PHONE_NUMBER_LENGTH = 20;

    public const MAX_COPY_CODE_LENGTH = 20;

    public const MAX_VOICE_CALL_TEXT_LENGTH = 20;

    public const MIN_VOICE_CALL_TTL_MINUTES = 1440;

    public const MAX_VOICE_CALL_TTL_MINUTES = 43200;

    /**
     * @param  array<string, mixed>  $fields
     */
    private function __construct(
        public string $type,
        private array $fields,
    ) {}

    /**
     * Sends the label back to you as a message when tapped.
     */
    public static function quickReply(string $text): self
    {
        return new self('QUICK_REPLY', ['text' => self::label($text)]);
    }

    /**
     * Opens a URL. It may end with one variable, `{{1}}`, as in `https://example.com/order/{{1}}`,
     * given an example of the full URL. Its value is set at send time whatever the
     * template's parameter format.
     */
    public static function url(string $text, string $url, ?string $example = null): self
    {
        Guard::text($url, self::MAX_URL_LENGTH, 'button URL');
        $fields = ['text' => self::label($text), 'url' => $url];

        if (! self::urlHasVariable($url)) {
            if ($example !== null) {
                throw InvalidRequest::invalid('button URL', 'has an example but no variable');
            }

            return new self('URL', $fields);
        }

        if ($example === null || trim($example) === '') {
            throw InvalidRequest::invalid('button URL', 'has a variable, so it needs an example');
        }

        $fields['example'] = [Guard::text($example, self::MAX_URL_LENGTH, 'button URL example')];

        return new self('URL', $fields);
    }

    public static function phoneNumber(string $text, string $phoneNumber): self
    {
        return new self('PHONE_NUMBER', [
            'text' => self::label($text),
            'phone_number' => Guard::text($phoneNumber, self::MAX_PHONE_NUMBER_LENGTH, 'button phone number'),
        ]);
    }

    /**
     * Copies a code, such as a coupon, given at send time. The example is at most 20 characters.
     */
    public static function copyCode(string $example): self
    {
        return new self('COPY_CODE', ['example' => Guard::text($example, self::MAX_COPY_CODE_LENGTH, 'copy code example')]);
    }

    /**
     * Opens a published flow, on the screen if one is given. Without one, the flow starts by
     * asking your endpoint for data.
     */
    public static function flow(string $text, string $flowId, ?string $navigateScreen = null): self
    {
        return self::flowButton($text, ['flow_id' => Guard::filled($flowId, 'flow ID')], $navigateScreen);
    }

    /**
     * Opens a flow defined inline by its Flow JSON instead of a published flow's ID.
     */
    public static function flowJson(string $text, string $flowJson, ?string $navigateScreen = null): self
    {
        try {
            json_decode($flowJson, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw InvalidRequest::invalid('flow JSON', 'is not valid JSON');
        }

        return self::flowButton($text, ['flow_json' => $flowJson], $navigateScreen);
    }

    /**
     * The button of a copy code authentication template. The label defaults to one in
     * the template's language, such as "Copy Code".
     */
    public static function copyCodeOtp(?string $text = null): self
    {
        return self::otp('copy_code', $text);
    }

    /**
     * A button that fills the code into your Android app with one tap, falling back to
     * copying it.
     *
     * @param  non-empty-list<SupportedApp>  $apps
     */
    public static function oneTapOtp(array $apps, ?string $text = null, ?string $autofillText = null): self
    {
        return self::otp('one_tap', $text, $autofillText, $apps);
    }

    /**
     * Sends the code straight to your Android app with no tap. Meta requires you to accept
     * its zero-tap terms: you must ensure users expect the code to be filled in for them.
     *
     * @param  non-empty-list<SupportedApp>  $apps
     */
    public static function zeroTapOtp(array $apps, bool $termsAccepted, ?string $text = null, ?string $autofillText = null): self
    {
        if (! $termsAccepted) {
            throw InvalidRequest::invalid('zero-tap button', 'needs the zero-tap terms accepted');
        }

        return self::otp('zero_tap', $text, $autofillText, $apps, ['zero_tap_terms_accepted' => true]);
    }

    /**
     * A button that calls the number sending the template.
     *
     * @param  string|null  $text  The label, up to 20 characters. WhatsApp shows "Call Now" without one.
     * @param  int|null  $ttlMinutes  How long the button works, from 1 to 30 days in minutes. Each send can change it.
     */
    public static function voiceCall(?string $text = null, ?int $ttlMinutes = null): self
    {
        $fields = array_filter([
            'text' => Guard::optionalText($text, self::MAX_VOICE_CALL_TEXT_LENGTH, 'call button text'),
            'ttl_minutes' => Guard::range($ttlMinutes, self::MIN_VOICE_CALL_TTL_MINUTES, self::MAX_VOICE_CALL_TTL_MINUTES, 'call button time to live'),
        ], static fn (string|int|null $value): bool => $value !== null);

        return new self('voice_call', $fields);
    }

    /**
     * "View catalog": opens your catalog, for catalog templates.
     */
    public static function catalog(): self
    {
        return new self('CATALOG', ['text' => 'View catalog']);
    }

    /**
     * "View items": opens the products chosen at send time, for multi-product templates.
     */
    public static function multiProduct(): self
    {
        return new self('MPM', ['text' => 'View items']);
    }

    /**
     * "View": opens the product in the header, for single-product templates and product cards.
     */
    public static function singleProduct(): self
    {
        return new self('SPM', ['text' => 'View']);
    }

    /**
     * Opens the order chosen at send time, for order details and checkout templates. India's
     * order details templates use the fixed "Review and Pay"; checkout buttons are "Buy now";
     * Brazil's may name the payment, such as "Copy Pix code".
     */
    public static function orderDetails(string $text = 'Review and Pay'): self
    {
        return new self('ORDER_DETAILS', ['text' => self::label($text)]);
    }

    /**
     * Collects a payment in Brazil, under the type's fixed label. Give an example code, line
     * or link for review, except for cards.
     */
    public static function paymentRequest(PaymentRequestType $type, ?string $example = null): self
    {
        $setting = ['type' => $type->value];
        $field = $type->valueField();

        if ($field !== null) {
            if ($example === null) {
                throw InvalidRequest::invalid('payment request button', 'needs an example '.str_replace('_', ' ', $field));
            }

            $setting[$type->value] = [$field => Guard::filled($example, 'payment request example')];
        }

        return new self('PAYMENT_REQUEST', ['text' => $type->label(), 'payment_setting' => $setting]);
    }

    public function isQuickReply(): bool
    {
        return $this->type === 'QUICK_REPLY';
    }

    public function isOtp(): bool
    {
        return $this->type === 'OTP';
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return ['type' => $this->type, ...$this->fields];
    }

    private static function label(string $text): string
    {
        return Guard::text($text, self::MAX_TEXT_LENGTH, 'button text');
    }

    /**
     * Whether the URL ends with its one variable, {{1}}, the only form Meta documents.
     */
    /**
     * Whether a button URL ends with its one variable, `{{1}}`. Any other variable is refused.
     */
    public static function urlHasVariable(string $url): bool
    {
        $count = preg_match_all('/\{\{([^}]*)\}\}/', $url, $matches);

        if ($count === 0 || $count === false) {
            return false;
        }

        if ($count > 1 || $matches[1][0] !== '1') {
            throw InvalidRequest::invalid('button URL', 'can have one variable only, {{1}}');
        }

        if (! str_ends_with($url, '{{1}}')) {
            throw InvalidRequest::invalid('button URL', 'can only have its variable at the end');
        }

        return true;
    }

    /**
     * @param  array<string, string>  $flow
     */
    private static function flowButton(string $text, array $flow, ?string $navigateScreen): self
    {
        $fields = ['text' => self::label($text), ...$flow];

        if ($navigateScreen === null) {
            $fields['flow_action'] = 'data_exchange';
        } else {
            $fields['flow_action'] = 'navigate';
            $fields['navigate_screen'] = Guard::filled($navigateScreen, 'flow screen');
        }

        return new self('FLOW', $fields);
    }

    /**
     * @param  list<SupportedApp>  $apps
     * @param  array<string, mixed>  $extra
     */
    private static function otp(string $otpType, ?string $text, ?string $autofillText = null, array $apps = [], array $extra = []): self
    {
        $fields = ['otp_type' => $otpType];

        if ($text !== null) {
            $fields['text'] = self::label($text);
        }

        if ($autofillText !== null) {
            $fields['autofill_text'] = self::label($autofillText);
        }

        if ($otpType !== 'copy_code') {
            if ($apps === []) {
                throw InvalidRequest::invalid(str_replace('_', '-', $otpType).' button', 'needs at least one supported app');
            }

            $fields['supported_apps'] = array_map(static fn (SupportedApp $app): array => $app->toArray(), $apps);
        }

        return new self('OTP', [...$fields, ...$extra]);
    }
}

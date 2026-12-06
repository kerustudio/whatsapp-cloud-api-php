<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates\Library;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Button;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\SupportedApp;

/**
 * The business's own details for a button of a Template Library template: its website, phone
 * number or app. Library templates with such buttons need them.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/template-library#library-template-button-inputs
 */
final readonly class LibraryButton
{
    /**
     * @param  array<string, mixed>  $fields
     */
    private function __construct(
        public string $type,
        private array $fields,
    ) {}

    /**
     * The website the button opens. It may end with one variable, `{{1}}`, given an example of
     * the full URL.
     */
    public static function url(string $baseUrl, ?string $example = null): self
    {
        Guard::text($baseUrl, Button::MAX_URL_LENGTH, 'library button URL');
        $url = ['base_url' => $baseUrl];

        if (Button::urlHasVariable($baseUrl)) {
            $url['url_suffix_example'] = Guard::text($example ?? throw InvalidRequest::invalid('library button URL', 'has a variable, so it needs an example'), Button::MAX_URL_LENGTH, 'library button URL example');
        } elseif ($example !== null) {
            throw InvalidRequest::invalid('library button URL', 'has an example but no variable');
        }

        return new self('URL', ['url' => $url]);
    }

    public static function phoneNumber(string $phoneNumber): self
    {
        return new self('PHONE_NUMBER', ['phone_number' => Guard::text(Guard::filled($phoneNumber, 'library button phone number'), Button::MAX_PHONE_NUMBER_LENGTH, 'library button phone number')]);
    }

    public static function copyCodeOtp(): self
    {
        return new self('OTP', ['otp_type' => 'COPY_CODE']);
    }

    /**
     * @param  non-empty-list<SupportedApp>  $apps
     */
    public static function oneTapOtp(array $apps): self
    {
        return new self('OTP', ['otp_type' => 'ONE_TAP', 'supported_apps' => self::apps($apps, 'one-tap')]);
    }

    /**
     * Meta requires its zero-tap terms accepted: users must expect the code to be filled in
     * for them.
     *
     * @param  non-empty-list<SupportedApp>  $apps
     */
    public static function zeroTapOtp(array $apps, bool $termsAccepted): self
    {
        if (! $termsAccepted) {
            throw InvalidRequest::invalid('zero-tap library button', 'needs the zero-tap terms accepted');
        }

        return new self('OTP', ['otp_type' => 'ZERO_TAP', 'zero_tap_terms_accepted' => true, 'supported_apps' => self::apps($apps, 'zero-tap')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return ['type' => $this->type, ...$this->fields];
    }

    /**
     * @param  list<SupportedApp>  $apps
     * @return list<array{package_name: string, signature_hash: string}>
     */
    private static function apps(array $apps, string $button): array
    {
        if ($apps === []) {
            throw InvalidRequest::invalid("{$button} library button", 'needs at least one supported app');
        }

        return array_map(static fn (SupportedApp $app): array => $app->toArray(), $apps);
    }
}

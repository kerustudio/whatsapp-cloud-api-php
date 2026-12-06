<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A phone number's calling settings. Unset settings are left out of updates, and read
 * settings include the restrictions Meta placed on the number.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/calling/call-settings
 */
final readonly class CallSettings
{
    /**
     * @param  list<string>|null  $iconCountries
     * @param  list<AudioCodec>|null  $additionalCodecs
     * @param  list<CallingRestriction>  $restrictions
     */
    private function __construct(
        public ?bool $enabled = null,
        public ?CallIconVisibility $iconVisibility = null,
        public ?array $iconCountries = null,
        public ?bool $callbackPermission = null,
        public ?CallPermissionMode $permissionMode = null,
        public ?CallHours $hours = null,
        public ?Sip $sip = null,
        public ?array $additionalCodecs = null,
        public ?Voicemail $voicemail = null,
        public array $restrictions = [],
    ) {}

    public static function make(): self
    {
        return new self;
    }

    /**
     * Reads the `calling` object Meta returns.
     *
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $status = static fn (string $key): ?bool => match (Data::string($data, $key)) {
            'ENABLED' => true,
            'DISABLED' => false,
            default => null,
        };

        $countries = Data::object($data, 'call_icons')['restrict_to_user_countries'] ?? null;
        $codecs = Data::object($data, 'audio')['additional_codecs'] ?? null;

        return new self(
            $status('status'),
            CallIconVisibility::tryFrom(Data::string($data, 'call_icon_visibility') ?? ''),
            is_array($countries) ? array_values(array_filter($countries, is_string(...))) : null,
            $status('callback_permission_status'),
            CallPermissionMode::tryFrom(Data::string($data, 'call_permission_mode') ?? ''),
            Data::object($data, 'call_hours') === [] ? null : CallHours::from(Data::object($data, 'call_hours')),
            Data::object($data, 'sip') === [] ? null : Sip::from(Data::object($data, 'sip')),
            is_array($codecs) ? array_values(array_filter(array_map(static fn (mixed $codec): ?AudioCodec => is_string($codec) ? AudioCodec::tryFrom($codec) : null, $codecs))) : null,
            Data::object($data, 'voicemail') === [] ? null : Voicemail::from(Data::object($data, 'voicemail')),
            array_map(CallingRestriction::from(...), Data::objects(Data::object($data, 'restrictions'), 'restrictions_list')),
        );
    }

    /**
     * Turns calling on or off. Off, the call icon is hidden.
     */
    public function enabled(bool $enabled = true): self
    {
        return $this->with(enabled: $enabled);
    }

    public function iconVisibility(CallIconVisibility $visibility): self
    {
        return $this->with(iconVisibility: $visibility);
    }

    /**
     * Limits the call icon to users with phone numbers from the countries.
     */
    public function showIconIn(string ...$countries): self
    {
        foreach ($countries as $country) {
            if (preg_match('/^[A-Z]{2}$/', $country) !== 1) {
                throw InvalidRequest::invalid('call icon country', "must be a two-letter country code such as UG, not {$country}");
            }
        }

        return $this->with(iconCountries: array_values(array_unique($countries)));
    }

    /**
     * Asks users who call you for permission to call them back.
     */
    public function callbackPermission(bool $enabled = true): self
    {
        return $this->with(callbackPermission: $enabled);
    }

    public function permissionMode(CallPermissionMode $mode): self
    {
        return $this->with(permissionMode: $mode);
    }

    public function hours(CallHours $hours): self
    {
        return $this->with(hours: $hours);
    }

    public function sip(Sip $sip): self
    {
        return $this->with(sip: $sip);
    }

    /**
     * Codecs offered besides Opus, which is always on.
     */
    public function additionalCodecs(AudioCodec ...$codecs): self
    {
        return $this->with(additionalCodecs: array_values(array_unique($codecs, SORT_REGULAR)));
    }

    public function voicemail(Voicemail $voicemail): self
    {
        return $this->with(voicemail: $voicemail);
    }

    public function isEmpty(): bool
    {
        return $this->enabled === null && ! $this->iconVisibility instanceof CallIconVisibility && $this->iconCountries === null
            && $this->callbackPermission === null && ! $this->permissionMode instanceof CallPermissionMode && ! $this->hours instanceof CallHours
            && ! $this->sip instanceof Sip && $this->additionalCodecs === null && ! $this->voicemail instanceof Voicemail;
    }

    /**
     * The `calling` object to send: only what was set.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        if ($this->isEmpty()) {
            throw InvalidRequest::invalid('call settings', 'change nothing');
        }

        $status = static fn (?bool $enabled): ?string => $enabled === null ? null : ($enabled ? 'ENABLED' : 'DISABLED');

        return array_filter([
            'status' => $status($this->enabled),
            'call_icon_visibility' => $this->iconVisibility?->value,
            'call_icons' => $this->iconCountries === null ? null : ['restrict_to_user_countries' => $this->iconCountries],
            'callback_permission_status' => $status($this->callbackPermission),
            'call_permission_mode' => $this->permissionMode?->value,
            'call_hours' => $this->hours?->toArray(),
            'sip' => $this->sip?->toArray(),
            'audio' => $this->additionalCodecs === null ? null : ['additional_codecs' => array_map(static fn (AudioCodec $codec): string => $codec->value, $this->additionalCodecs)],
            'voicemail' => $this->voicemail?->toArray(),
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @param  list<string>|null  $iconCountries
     * @param  list<AudioCodec>|null  $additionalCodecs
     */
    private function with(
        ?bool $enabled = null,
        ?CallIconVisibility $iconVisibility = null,
        ?array $iconCountries = null,
        ?bool $callbackPermission = null,
        ?CallPermissionMode $permissionMode = null,
        ?CallHours $hours = null,
        ?Sip $sip = null,
        ?array $additionalCodecs = null,
        ?Voicemail $voicemail = null,
    ): self {
        return new self(
            $enabled ?? $this->enabled,
            $iconVisibility ?? $this->iconVisibility,
            $iconCountries ?? $this->iconCountries,
            $callbackPermission ?? $this->callbackPermission,
            $permissionMode ?? $this->permissionMode,
            $hours ?? $this->hours,
            $sip ?? $this->sip,
            $additionalCodecs ?? $this->additionalCodecs,
            $voicemail ?? $this->voicemail,
            $this->restrictions,
        );
    }
}

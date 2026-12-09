<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Templates;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Media\Media;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * A value for a template variable. Templates created with named parameters take each value
 * with its `{{name}}`. Positional templates take them in the order of `{{1}}`, `{{2}}`…
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/overview#parameter-formats
 */
final readonly class Parameter
{
    /**
     * @param  array<string, mixed>  $value
     */
    private function __construct(
        public string $type,
        private array $value,
        public ?string $name = null,
    ) {}

    public static function text(string $text, ?string $name = null): self
    {
        return new self('text', ['text' => $text], self::name($name));
    }

    /**
     * An amount in the currency's minor units times ten: Meta's `amount_1000`, so 100000 is 100.00.
     */
    public static function currency(string $code, int $amount1000, string $fallback, ?string $name = null): self
    {
        if (preg_match('/^[A-Z]{3}$/', $code) !== 1) {
            throw InvalidMessage::invalid('currency code', "[{$code}] is not an ISO 4217 code");
        }

        return new self('currency', ['currency' => [
            'fallback_value' => Assert::filled($fallback, 'currency fallback'),
            'code' => $code,
            'amount_1000' => $amount1000,
        ]], self::name($name));
    }

    /**
     * Cloud API always shows the fallback text as written.
     */
    public static function dateTime(string $fallback, ?string $name = null): self
    {
        return new self('date_time', ['date_time' => ['fallback_value' => Assert::filled($fallback, 'date fallback')]], self::name($name));
    }

    public static function image(Media|string $image): self
    {
        return new self('image', ['image' => Media::from($image)->toArray()]);
    }

    public static function video(Media|string $video): self
    {
        return new self('video', ['video' => Media::from($video)->toArray()]);
    }

    /**
     * Template documents must be PDFs.
     */
    public static function document(Media|string $document): self
    {
        return new self('document', ['document' => Media::from($document)->toArray()]);
    }

    /**
     * A location header, for utility and marketing templates.
     */
    public static function location(float $latitude, float $longitude, ?string $name = null, ?string $address = null): self
    {
        if (! ($latitude >= -90 && $latitude <= 90 && $longitude >= -180 && $longitude <= 180)) {
            throw InvalidMessage::invalid('location', sprintf('[%.15g, %.15g] is not a latitude and longitude', $latitude, $longitude));
        }

        return new self('location', ['location' => array_filter([
            'latitude' => self::decimal($latitude),
            'longitude' => self::decimal($longitude),
            'name' => $name,
            'address' => $address,
        ], static fn (?string $value): bool => $value !== null)]);
    }

    /**
     * A group, which WhatsApp turns into the group's invite link on delivery. For the group
     * invite templates of Meta's template library.
     */
    public static function group(Group|string $group): self
    {
        $group = $group instanceof Group ? $group : Group::id($group);

        return new self('group_id', ['group_id' => $group->id]);
    }

    /**
     * A product from your catalog, for single-product template headers and product cards.
     */
    public static function product(string $catalogId, string $productRetailerId): self
    {
        return new self('product', ['product' => [
            'product_retailer_id' => Assert::filled($productRetailerId, 'product retailer ID'),
            'catalog_id' => Assert::filled($catalogId, 'catalog ID'),
        ]]);
    }

    /**
     * The same value under a parameter name, for templates created with named parameters.
     */
    public function named(string $name): self
    {
        if (! in_array($this->type, ['text', 'currency', 'date_time'], true)) {
            throw InvalidMessage::invalid("{$this->type} parameter", 'cannot be named');
        }

        return new self($this->type, $this->value, self::name($name));
    }

    /**
     * Whether the parameter is media, a location or a product, which only headers and cards take.
     */
    public function isHeaderOnly(): bool
    {
        return in_array($this->type, ['image', 'video', 'document', 'location', 'product'], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $parameter = ['type' => $this->type];

        if ($this->name !== null) {
            $parameter['parameter_name'] = $this->name;
        }

        return [...$parameter, ...$this->value];
    }

    /**
     * Writes a coordinate in plain decimal notation, as the shortest digits that read back as
     * the same float. A string cast would cut them to 14 significant digits, and below 0.0001
     * JSON uses an exponent, so those values are written to 14 decimal places instead.
     */
    private static function decimal(float $value): string
    {
        $decimal = json_encode($value, JSON_THROW_ON_ERROR);

        if (str_contains($decimal, 'e')) {
            $decimal = rtrim(rtrim(number_format($value, 14, '.', ''), '0'), '.');
        }

        return $decimal === '-0' ? '0' : $decimal;
    }

    private static function name(?string $name): ?string
    {
        return $name === null ? null : Assert::filled($name, 'parameter name');
    }
}

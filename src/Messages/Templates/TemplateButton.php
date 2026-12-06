<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Templates;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\CallButton;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\ProductSection;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;
use KeruStudio\WhatsAppCloudApi\Payments\OrderDetails;
use KeruStudio\WhatsAppCloudApi\Payments\PaymentRequest;

/**
 * The value for one of a template's buttons, addressed by its position (0 to 9) in the
 * template. Buttons without variables, such as phone number buttons, need no value.
 */
final readonly class TemplateButton
{
    public const MAX_INDEX = 9;

    public const MAX_COUPON_CODE_LENGTH = 20;

    public const MAX_PRODUCT_SECTIONS = 10;

    /** @var list<array<string, mixed>> */
    private array $parameters;

    /**
     * @param  array<string, mixed>  ...$parameters  none for buttons sent without parameters
     */
    private function __construct(
        public string $subType,
        public int $index,
        array ...$parameters,
    ) {
        if ($index < 0 || $index > self::MAX_INDEX) {
            throw InvalidMessage::invalid('button index', 'must be between 0 and '.self::MAX_INDEX);
        }

        $this->parameters = array_values($parameters);
    }

    /**
     * The payload WhatsApp returns in the webhook when the quick reply is tapped.
     */
    public static function quickReply(int $index, string $payload): self
    {
        return new self('quick_reply', $index, ['type' => 'payload', 'payload' => Assert::filled($payload, 'quick reply payload')]);
    }

    /**
     * Fills the variable at the end of a URL button. The value is percent-encoded, as Meta
     * requires. {@see encodedUrl()} takes a value that is encoded already.
     */
    public static function url(int $index, string $value, ?string $name = null): self
    {
        return self::encodedUrl($index, rawurlencode($value), $name);
    }

    public static function encodedUrl(int $index, string $value, ?string $name = null): self
    {
        $parameter = ['type' => 'text'];

        if ($name !== null) {
            $parameter['parameter_name'] = Assert::filled($name, 'parameter name');
        }

        return new self('url', $index, [...$parameter, 'text' => Assert::filled($value, 'URL button value')]);
    }

    /**
     * The values for a template's call button.
     *
     * @param  int|null  $ttlMinutes  How long the button works, from 1 minute to 30 days. Replaces the time set on the template.
     * @param  string|null  $payload  Your own tracking string, sent back as `cta_payload` in the call's webhooks.
     */
    public static function voiceCall(int $index = 0, ?int $ttlMinutes = null, ?string $payload = null): self
    {
        $parameters = [];

        if ($ttlMinutes !== null) {
            $parameters[] = ['type' => 'ttl_minutes', 'ttl_minutes' => Assert::range($ttlMinutes, 1, CallButton::MAX_TTL_MINUTES, 'call button time to live')];
        }

        if ($payload !== null) {
            $parameters[] = ['type' => 'payload', 'payload' => Assert::text($payload, CallButton::MAX_PAYLOAD_LENGTH, 'call button payload')];
        }

        return new self('voice_call', $index, ...$parameters);
    }

    /**
     * The code a copy code button puts on the clipboard. Limited-time offer templates allow
     * 15 characters, and coupon templates 20.
     */
    public static function copyCode(int $index, string $code): self
    {
        return new self('copy_code', $index, ['type' => 'coupon_code', 'coupon_code' => Assert::text($code, self::MAX_COUPON_CODE_LENGTH, 'coupon code')]);
    }

    /**
     * The one-time password of an authentication template, for its copy code or one-tap button.
     */
    public static function oneTimePassword(string $code, int $index = 0): self
    {
        return new self('url', $index, ['type' => 'text', 'text' => Assert::text($code, 15, 'one-time password')]);
    }

    /**
     * Opens the template's flow with your token and the first screen's data.
     *
     * @param  array<string, mixed>  $data
     */
    public static function flow(int $index, ?string $token = null, array $data = []): self
    {
        $action = [];

        if ($token !== null) {
            $action['flow_token'] = Assert::filled($token, 'flow token');
        }

        if ($data !== []) {
            $action['flow_action_data'] = $data;
        }

        return new self('flow', $index, ['type' => 'action', 'action' => (object) $action]);
    }

    /**
     * The "View catalog" button of a catalog template, optionally headed by a product's image.
     * Without one, Meta uses the catalog's first product.
     */
    public static function catalog(int $index = 0, ?string $thumbnailProductRetailerId = null): self
    {
        if ($thumbnailProductRetailerId === null) {
            return new self('CATALOG', $index);
        }

        return new self('CATALOG', $index, ['type' => 'action', 'action' => [
            'thumbnail_product_retailer_id' => Assert::filled($thumbnailProductRetailerId, 'thumbnail product retailer ID'),
        ]]);
    }

    /**
     * The order an order details or checkout button opens. Each checkout button of a
     * carousel needs its own reference ID.
     */
    public static function orderDetails(OrderDetails $details, int $index = 0): self
    {
        return new self('order_details', $index, ['type' => 'action', 'action' => ['order_details' => $details->toArray()]]);
    }

    /**
     * The payment a payment request button collects, in Brazil.
     */
    public static function paymentRequest(int $index, PaymentRequest $request): self
    {
        return new self('payment_request', $index, ['type' => 'action', 'action' => ['payment_request' => $request->toArray()]]);
    }

    /**
     * The products a multi-product template shows: up to 10 sections and 30 products, headed
     * by one product's image. Sections need titles when there are several.
     */
    public static function multiProduct(int $index, string $thumbnailProductRetailerId, ProductSection ...$sections): self
    {
        $sections = array_values($sections);
        Assert::count($sections, 1, self::MAX_PRODUCT_SECTIONS, 'product sections');
        ProductSection::assertFitTogether($sections);

        return new self('mpm', $index, ['type' => 'action', 'action' => [
            'thumbnail_product_retailer_id' => Assert::filled($thumbnailProductRetailerId, 'thumbnail product retailer ID'),
            'sections' => array_map(static fn (ProductSection $section): array => $section->toArray(), $sections),
        ]]);
    }

    /**
     * @return array{type: string, sub_type: string, index: string, parameters?: list<array<string, mixed>>}
     */
    public function toArray(): array
    {
        $button = ['type' => 'button', 'sub_type' => $this->subType, 'index' => (string) $this->index];

        return $this->parameters === [] ? $button : [...$button, 'parameters' => $this->parameters];
    }
}

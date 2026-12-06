<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Marketing;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Fingerprint;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * A user tapped the body or call-to-action of a marketing message sent through the Marketing
 * Messages API. Meta reports clicks on messages sent in the last 7 days. The click ID is also
 * added to the URL the user opens.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/marketing-messages/track-click-events
 */
final readonly class LinkClick implements Update
{
    public const ACTION = 'marketing_messages_link_click';

    public const CALL_TO_ACTION = 'cta';

    public const BODY = 'body';

    public function __construct(
        public ?DateTimeImmutable $at,
        public ?string $component,
        public ?string $clickId,
        public ?string $trackingToken,
        public ?string $productId,
    ) {}

    /**
     * @param  array<string, mixed>  $action
     */
    public static function from(array $action): self
    {
        $click = Data::object($action, 'marketing_messages_link_click_data');

        return new self(
            Data::time($action, 'timestamp'),
            Data::string($click, 'click_component'),
            Data::string($click, 'click_id'),
            Data::string($click, 'tracking_token'),
            Data::string($click, 'product_id'),
        );
    }

    public function onCallToAction(): bool
    {
        return $this->component === self::CALL_TO_ACTION;
    }

    public function onBody(): bool
    {
        return $this->component === self::BODY;
    }

    public function dedupeKey(): string
    {
        return 'link_click:'.Fingerprint::of($this);
    }
}

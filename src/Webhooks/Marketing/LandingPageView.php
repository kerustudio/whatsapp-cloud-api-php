<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Marketing;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Fingerprint;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * A landing page opened in WhatsApp's in-app browser from a marketing message link. It shares
 * its tracking token, or else its click ID, with the {@see LinkClick} that opened it. Meta
 * sends the two in either order, and may send a view without its click. Neither key is
 * guaranteed.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/marketing-messages/track-landing-page-views
 */
final readonly class LandingPageView implements Update
{
    public const ACTION = 'landing_page_view';

    public function __construct(
        public ?DateTimeImmutable $at,
        public ?string $clickId,
        public ?string $trackingToken,
    ) {}

    /**
     * @param  array<string, mixed>  $action
     */
    public static function from(array $action): self
    {
        $view = Data::object($action, 'marketing_messages_link_click_data');

        return new self(
            Data::time($action, 'timestamp'),
            Data::string($view, 'click_id'),
            Data::string($view, 'tracking_token'),
        );
    }

    /**
     * Whether this view came from the click, matched by tracking token, or else by click ID.
     */
    public function follows(LinkClick $click): bool
    {
        if ($this->trackingToken !== null && $click->trackingToken !== null) {
            return $this->trackingToken === $click->trackingToken;
        }

        return $this->clickId !== null && $this->clickId === $click->clickId;
    }

    public function dedupeKey(): string
    {
        return 'landing_page_view:'.Fingerprint::of($this);
    }
}

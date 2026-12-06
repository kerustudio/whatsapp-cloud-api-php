<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\MarketingMessages;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Messages\Template;

/**
 * A marketing template sent through the Marketing Messages API, with its sending options.
 * Activity sharing defaults to the account's setting. A bid multiplier scales the template's
 * max price for this message only, and needs a phone number, since max price templates can't
 * go to a BSUID (error 131062).
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/marketing-messages/send-marketing-messages#send-marketing-template-messages
 */
final readonly class MarketingMessage
{
    public function __construct(
        public Template $template,
        public ?ProductPolicy $policy = null,
        public ?bool $activitySharing = null,
        public ?float $bidMultiplier = null,
    ) {
        if ($bidMultiplier !== null && $bidMultiplier <= 0) {
            throw InvalidRequest::invalid('bid multiplier', "must be above 0, not {$bidMultiplier}");
        }

        if ($bidMultiplier !== null && $template->recipient()?->to === null) {
            throw InvalidRequest::invalid('bid multiplier', 'needs a recipient phone number, since max price templates cannot be sent to a BSUID');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $body = $this->template->toArray();

        if ($this->policy instanceof ProductPolicy) {
            $body['product_policy'] = $this->policy->value;
        }

        if ($this->activitySharing !== null) {
            $body['message_activity_sharing'] = $this->activitySharing;
        }

        if ($this->bidMultiplier !== null) {
            $body['bid_spec'] = ['per_message_bid_multiplier' => $this->bidMultiplier];
        }

        return $body;
    }
}

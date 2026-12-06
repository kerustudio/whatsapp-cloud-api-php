<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\MarketingMessages;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;

/**
 * Opt-ins and opt-outs of automatic creative optimizations, for one template or a whole
 * WhatsApp Business Account. Features left out keep their current setting. Templates start
 * with every feature on, and accounts with every feature off.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/marketing-messages/send-marketing-messages#configure-automatic-creative-optimizations-template-level
 */
final class CreativeFeatures
{
    /** @var array<string, bool> */
    private array $enrolment = [];

    public static function make(): self
    {
        return new self;
    }

    public function optIn(CreativeFeature ...$features): self
    {
        return $this->enrol($features, true);
    }

    public function optOut(CreativeFeature ...$features): self
    {
        return $this->enrol($features, false);
    }

    /**
     * The `degrees_of_freedom_spec` object.
     *
     * @return array{creative_features_spec: array<string, array{enroll_status: string}>}
     */
    public function toArray(): array
    {
        if ($this->enrolment === []) {
            throw InvalidRequest::invalid('creative features', 'need at least one feature to opt in or out of');
        }

        return ['creative_features_spec' => array_map(
            static fn (bool $optedIn): array => ['enroll_status' => $optedIn ? 'OPT_IN' : 'OPT_OUT'],
            $this->enrolment,
        )];
    }

    /**
     * @param  array<CreativeFeature>  $features
     */
    private function enrol(array $features, bool $optedIn): self
    {
        $copy = clone $this;

        foreach ($features as $feature) {
            $copy->enrolment[$feature->value] = $optedIn;
        }

        return $copy;
    }
}

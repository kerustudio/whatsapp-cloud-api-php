<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\MarketingMessages;

use KeruStudio\WhatsAppCloudApi\MarketingMessages\CreativeFeature;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * Which automatic creative optimizations a template or account is opted in to, keyed by
 * Meta's lowercase feature name so features added later are kept.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/marketing-messages/send-marketing-messages#automatic-creative-optimizations
 */
final readonly class CreativeFeatureEnrolment
{
    /**
     * @param  array<string, bool>  $features
     */
    public function __construct(public array $features) {}

    /**
     * Reads a `degrees_of_freedom_spec`. Templates list each feature as a key and value, while
     * accounts return one map of features inside a `data` list.
     *
     * @param  array<string, mixed>  $spec
     */
    public static function from(array $spec): self
    {
        $features = [];

        foreach (Data::objects($spec, 'creative_features_spec') as $entry) {
            $key = Data::string($entry, 'key');

            if ($key !== null) {
                $features[strtolower($key)] = Data::string(Data::object($entry, 'value'), 'enroll_status') === 'OPT_IN';

                continue;
            }

            foreach ($entry as $feature => $status) {
                $features[strtolower($feature)] = $status === 'OPT_IN';
            }
        }

        foreach (Data::objects($spec, 'data') as $account) {
            $features = [...$features, ...self::from($account)->features];
        }

        return new self($features);
    }

    /**
     * Whether the feature is on, or null when Meta didn't report it.
     */
    public function isOptedIn(CreativeFeature $feature): ?bool
    {
        return $this->features[$feature->value] ?? null;
    }
}

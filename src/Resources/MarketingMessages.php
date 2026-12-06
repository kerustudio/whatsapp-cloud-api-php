<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\MarketingMessagesContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidConfiguration;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\MarketingMessages\CreativeFeatures;
use KeruStudio\WhatsAppCloudApi\MarketingMessages\MarketingMessage;
use KeruStudio\WhatsAppCloudApi\MarketingMessages\ProductPolicy;
use KeruStudio\WhatsAppCloudApi\MarketingMessages\ReachWindow;
use KeruStudio\WhatsAppCloudApi\Messages\Template;
use KeruStudio\WhatsAppCloudApi\Responses\MarketingMessages\MarketingSettings;
use KeruStudio\WhatsAppCloudApi\Responses\MarketingMessages\ReachEstimate;
use KeruStudio\WhatsAppCloudApi\Responses\Messages\SendResponse;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * The Marketing Messages API: marketing templates sent with Meta's delivery optimizations,
 * from the client's phone number. Settings, creative optimizations and reach estimates belong
 * to the WhatsApp Business Account.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/marketing-messages/send-marketing-messages
 */
final readonly class MarketingMessages implements MarketingMessagesContract
{
    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
        private ?string $businessAccountId,
    ) {}

    /**
     * Sends a marketing template. Meta refuses every other kind of message here.
     */
    public function send(Template $message, ?ProductPolicy $policy = null, ?bool $activitySharing = null, ?float $bidMultiplier = null): SendResponse
    {
        $body = (new MarketingMessage($message, $policy, $activitySharing, $bidMultiplier))->toArray();

        return SendResponse::from($this->transporter->request(Payload::post($this->phoneNumberId.'/marketing_messages', $body)));
    }

    /**
     * @throws InvalidConfiguration when the client has no WhatsApp Business Account ID
     */
    public function settings(): MarketingSettings
    {
        return MarketingSettings::from($this->transporter->request(Payload::get($this->account(), ['fields' => MarketingSettings::FIELDS])));
    }

    /**
     * Makes Cloud API refuse the account's marketing templates with error 131063. Once onboarded,
     * marketing templates then go only through this API.
     *
     * @throws InvalidConfiguration when the client has no WhatsApp Business Account ID
     */
    public function disableOnCloudApi(): void
    {
        $this->transporter->request(Payload::post($this->account(), ['disable_marketing_messages_on_cloud_api' => true]));
    }

    /**
     * @throws InvalidConfiguration when the client has no WhatsApp Business Account ID
     */
    public function enableOnCloudApi(): void
    {
        $this->transporter->request(Payload::post($this->account(), ['disable_marketing_messages_on_cloud_api' => false]));
    }

    /**
     * Sets the automatic creative optimizations for every template of the account.
     *
     * @throws InvalidConfiguration when the client has no WhatsApp Business Account ID
     */
    public function updateCreativeFeatures(CreativeFeatures $features): void
    {
        $this->transporter->request(Payload::post($this->account(), ['degrees_of_freedom_spec' => $features->toArray()]));
    }

    /**
     * Estimated deliveries and costs at several max prices, for users in the given ISO 3166-1
     * alpha-2 countries.
     *
     * @param  list<string>  $countries
     *
     * @throws InvalidConfiguration when the client has no WhatsApp Business Account ID
     */
    public function estimateReach(array $countries, ReachWindow $window = ReachWindow::Week): ReachEstimate
    {
        if ($countries === []) {
            throw InvalidRequest::empty('reach estimate countries');
        }

        $targeting = ['geo_locations' => ['countries' => array_map(
            static fn (string $country): string => Guard::countryCode($country, 'reach estimate country'),
            $countries,
        )]];

        return ReachEstimate::from($this->transporter->request(Payload::get($this->account().'/reachestimate', [
            'targeting_spec' => json_encode($targeting, JSON_THROW_ON_ERROR),
            'date_interval' => $window->value,
        ])));
    }

    private function account(): string
    {
        return $this->businessAccountId ?? throw InvalidConfiguration::businessAccountRequired('Marketing message settings');
    }
}

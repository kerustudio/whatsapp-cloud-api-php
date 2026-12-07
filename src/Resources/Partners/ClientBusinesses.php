<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources\Partners;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\ClientBusinessesContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\BusinessReference;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * The customer businesses connected to the client's app, and their onboarding to Marketing
 * Messages Lite. The onboarding request is approved by the customer in Meta Business Suite.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/application/application-connected-client-businesses
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/marketing-messages/onboard-business-customers
 */
final readonly class ClientBusinesses implements ClientBusinessesContract
{
    public const MAX_PER_PAGE = 100;

    public function __construct(
        private TransporterContract $transporter,
        private string $appId,
    ) {}

    /**
     * @return Page<BusinessReference>
     */
    public function list(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, self::MAX_PER_PAGE, 'page size');

        $data = $this->transporter->request(Payload::get($this->appId.'/connected_client_businesses', [
            'fields' => 'id,name',
            ...Page::query($limit, $after, $before),
        ]));

        return Page::from($data, Data::objects($data, 'data'), BusinessReference::from(...));
    }

    /**
     * Asks a customer business to onboard its partners to Marketing Messages Lite, and returns
     * the request's ID.
     */
    public function onboardToMarketingMessagesLite(string $businessId, ?string $solutionId = null): string
    {
        $data = $this->transporter->request(Payload::post(
            Guard::filled($businessId, 'business ID').'/onboard_partners_to_mm_lite',
            $solutionId === null ? null : ['solution_id' => Guard::filled($solutionId, 'solution ID')],
        ));

        return Data::id($data, 'request_id') ?? throw UnexpectedResponse::missing('request ID', $data);
    }
}

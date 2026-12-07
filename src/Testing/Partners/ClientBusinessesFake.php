<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing\Partners;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\ClientBusinessesContract;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\ClientBusinesses;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\BusinessReference;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Testing\FakeErrors;

/**
 * The client businesses a test connects with {@see connect()}, and the Marketing Messages Lite
 * onboarding requested for them.
 */
final class ClientBusinessesFake implements ClientBusinessesContract
{
    /** @var array<string, BusinessReference> */
    private array $businesses = [];

    /** @var array<string, array{businessId: string, solutionId: ?string}> */
    private array $onboardingRequests = [];

    public function connect(string $id, string $name): BusinessReference
    {
        return $this->businesses[$id] = new BusinessReference($id, $name);
    }

    /**
     * @return Page<BusinessReference>
     */
    public function list(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, ClientBusinesses::MAX_PER_PAGE, 'page size');

        return new Page(array_values($this->businesses), null, null, false);
    }

    public function onboardToMarketingMessagesLite(string $businessId, ?string $solutionId = null): string
    {
        if (! isset($this->businesses[Guard::filled($businessId, 'business ID')])) {
            throw FakeErrors::unknownObject($businessId);
        }

        $id = sprintf('5%014d', count($this->onboardingRequests) + 1);
        $this->onboardingRequests[$id] = ['businessId' => $businessId, 'solutionId' => $solutionId];

        return $id;
    }

    /**
     * @return array<string, array{businessId: string, solutionId: ?string}> by request ID
     */
    public function onboardingRequests(): array
    {
        return $this->onboardingRequests;
    }
}

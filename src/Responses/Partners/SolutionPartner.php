<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Partners;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A partner app in a multi-partner solution, and the permissions it has on the business
 * accounts onboarded through it.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/multi-partner-solutions
 */
final readonly class SolutionPartner
{
    /**
     * @param  list<string>  $permissions
     */
    public function __construct(
        public ?string $appId,
        public ?string $appName,
        public array $permissions,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $app = Data::object($data, 'partner_app');

        return new self(Data::id($app, 'id'), Data::string($app, 'name'), Data::strings($data, 'partner_permissions'));
    }
}

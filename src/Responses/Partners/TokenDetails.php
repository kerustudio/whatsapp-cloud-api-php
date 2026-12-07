<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Partners;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * What an access token grants: its app, user, permissions, and the objects each permission
 * covers. After Embedded Signup, the business accounts the customer shared are the targets of
 * `whatsapp_business_management`, newest first.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/manage-accounts
 */
final readonly class TokenDetails
{
    /**
     * @param  list<string>  $scopes
     * @param  array<string, list<string>>  $granularScopes  object IDs by permission
     */
    public function __construct(
        public bool $valid,
        public ?string $appId,
        public ?string $type,
        public ?string $userId,
        public ?DateTimeImmutable $expiresAt,
        public array $scopes,
        public array $granularScopes,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $granularScopes = [];

        foreach (Data::objects($data, 'granular_scopes') as $scope) {
            $name = Data::string($scope, 'scope');

            if ($name !== null) {
                $granularScopes[$name] = Data::strings($scope, 'target_ids');
            }
        }

        $expiresAt = Data::int($data, 'expires_at');

        return new self(
            Data::bool($data, 'is_valid'),
            Data::id($data, 'app_id'),
            Data::string($data, 'type'),
            Data::id($data, 'user_id'),
            $expiresAt === null || $expiresAt === 0 ? null : Data::time($data, 'expires_at'),
            Data::strings($data, 'scopes'),
            $granularScopes,
        );
    }

    /**
     * The business accounts the token may manage, newest first.
     *
     * @return list<string>
     */
    public function businessAccountIds(): array
    {
        return $this->granularScopes['whatsapp_business_management'] ?? [];
    }
}

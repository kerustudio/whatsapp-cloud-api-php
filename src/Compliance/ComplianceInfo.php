<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Compliance;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * The compliance information India requires of a business messaging its residents: the legal
 * entity, a grievance officer and customer care contacts. The entity name is 2 to 128
 * characters. A custom entity type is required with {@see EntityType::Other}. Registration
 * is stated only for {@see EntityType::Other} and {@see EntityType::Partnership}.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/whatsapp-business-phone-number/business-compliance-information-api
 */
final readonly class ComplianceInfo
{
    public const MIN_ENTITY_NAME_LENGTH = 2;

    public const MAX_ENTITY_NAME_LENGTH = 128;

    public const MAX_EMAIL_LENGTH = 127;

    private function __construct(
        public string $entityName,
        public EntityType $entityType,
        public GrievanceOfficer $grievanceOfficer,
        public CustomerCare $customerCare,
        public ?string $customEntityType = null,
        public ?bool $registered = null,
    ) {}

    public static function make(
        string $entityName,
        EntityType $entityType,
        GrievanceOfficer $grievanceOfficer,
        CustomerCare $customerCare,
        ?string $customEntityType = null,
    ): self {
        if (mb_strlen(Guard::text($entityName, self::MAX_ENTITY_NAME_LENGTH, 'entity name')) < self::MIN_ENTITY_NAME_LENGTH) {
            throw InvalidRequest::invalid('entity name', 'must be at least '.self::MIN_ENTITY_NAME_LENGTH.' characters');
        }

        if ($entityType === EntityType::Other && $customEntityType === null) {
            throw InvalidRequest::invalid('custom entity type', 'is required when the entity type is OTHER');
        }

        return new self(
            $entityName,
            $entityType,
            $grievanceOfficer,
            $customerCare,
            $customEntityType === null ? null : Guard::filled($customEntityType, 'custom entity type'),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $entityName = Data::string($data, 'entity_name');
        $entityType = EntityType::tryFrom(strtoupper(Data::string($data, 'entity_type') ?? ''));
        $grievanceOfficer = GrievanceOfficer::from(Data::object($data, 'grievance_officer_details'));
        $customerCare = CustomerCare::from(Data::object($data, 'customer_care_details'));

        if ($entityName === null || $entityType === null || ! $grievanceOfficer instanceof GrievanceOfficer || ! $customerCare instanceof CustomerCare) {
            return null;
        }

        $registered = $data['is_registered'] ?? null;

        return new self(
            $entityName,
            $entityType,
            $grievanceOfficer,
            $customerCare,
            Data::string($data, 'entity_type_custom'),
            is_bool($registered) ? $registered : null,
        );
    }

    public function registered(bool $registered = true): self
    {
        if (! in_array($this->entityType, [EntityType::Other, EntityType::Partnership], true)) {
            throw InvalidRequest::invalid('registration', 'is stated only for OTHER and PARTNERSHIP entity types');
        }

        return new self($this->entityName, $this->entityType, $this->grievanceOfficer, $this->customerCare, $this->customEntityType, $registered);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'messaging_product' => 'whatsapp',
            'entity_name' => $this->entityName,
            'entity_type' => $this->entityType->value,
            'entity_type_custom' => $this->customEntityType,
            'is_registered' => $this->registered,
            'grievance_officer_details' => $this->grievanceOfficer->toArray(),
            'customer_care_details' => $this->customerCare->toArray(),
        ], static fn (mixed $value): bool => $value !== null);
    }
}

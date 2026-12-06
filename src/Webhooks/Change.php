<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Webhooks\Flows\FlowEvent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Payments\PaymentConfigurationUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\PhoneNumbers\PhoneNumberNameUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\PhoneNumbers\PhoneNumberQualityUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Templates\TemplateCategoryUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Templates\TemplateComponentsUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Templates\TemplateQualityUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Templates\TemplateStatusUpdate;

/**
 * One change in a webhook, named by the field you subscribed to. Fields this package knows
 * are parsed into a {@see ChangeValue}; every change keeps its value as Meta sent it.
 */
final readonly class Change
{
    /**
     * The value class for each single-field change. Group fields share {@see GroupsValue}.
     *
     * @var list<class-string<ChangeValue>>
     */
    private const VALUES = [
        MessagesValue::class,
        UsernameUpdate::class,
        TemplateStatusUpdate::class,
        TemplateQualityUpdate::class,
        TemplateCategoryUpdate::class,
        TemplateComponentsUpdate::class,
        PhoneNumberQualityUpdate::class,
        PhoneNumberNameUpdate::class,
        FlowEvent::class,
        PaymentConfigurationUpdate::class,
    ];

    /**
     * @param  array<string, mixed>  $value
     */
    public function __construct(
        public string $field,
        public array $value,
        public ?ChangeValue $parsed,
    ) {}

    /**
     * @param  array<string, mixed>  $value
     */
    public static function from(string $field, array $value, ?DateTimeImmutable $at = null): self
    {
        $class = self::valueClass($field);

        return new self($field, $value, $class === null ? null : $class::from($value, $at));
    }

    /**
     * The parsed value when it is of the class, such as `$change->parsedAs(FlowEvent::class)`.
     *
     * @template T of ChangeValue
     *
     * @param  class-string<T>  $class
     * @return T|null
     */
    public function parsedAs(string $class): ?ChangeValue
    {
        return $this->parsed instanceof $class ? $this->parsed : null;
    }

    public function messages(): ?MessagesValue
    {
        return $this->parsedAs(MessagesValue::class);
    }

    public function groups(): ?GroupsValue
    {
        return $this->parsedAs(GroupsValue::class);
    }

    public function usernameUpdate(): ?UsernameUpdate
    {
        return $this->parsedAs(UsernameUpdate::class);
    }

    /**
     * @return class-string<ChangeValue>|null
     */
    private static function valueClass(string $field): ?string
    {
        if (in_array($field, GroupsValue::FIELDS, true)) {
            return GroupsValue::class;
        }

        foreach (self::VALUES as $class) {
            if ($class::FIELD === $field) {
                return $class;
            }
        }

        return null;
    }
}

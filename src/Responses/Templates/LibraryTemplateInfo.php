<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Templates;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A Template Library template. Its body has positional parameters with sample values, and
 * each parameter's type, such as `TEXT`, `AMOUNT` or `DATE`, which Meta checks when it is
 * sent. Buttons of type `FLOW` are forms powered by WhatsApp Flows.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/template-library
 */
final readonly class LibraryTemplateInfo
{
    /**
     * @param  list<string>  $industries
     * @param  list<string>  $bodyParameters
     * @param  list<string>  $bodyParameterTypes
     * @param  list<array<string, mixed>>  $buttons
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $id,
        public ?string $name,
        public ?string $language,
        public ?string $categoryValue,
        public ?string $topic,
        public ?string $useCase,
        public array $industries,
        public ?string $header,
        public ?string $body,
        public array $bodyParameters,
        public array $bodyParameterTypes,
        public array $buttons,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $id = Data::id($data, 'id');

        return $id === null ? null : new self(
            $id,
            Data::string($data, 'name'),
            Data::string($data, 'language'),
            Data::string($data, 'category'),
            Data::string($data, 'topic'),
            Data::string($data, 'usecase'),
            Data::strings($data, 'industry'),
            Data::string($data, 'header'),
            Data::string($data, 'body'),
            Data::strings($data, 'body_params'),
            Data::strings($data, 'body_param_types'),
            Data::objects($data, 'buttons'),
            $data,
        );
    }
}

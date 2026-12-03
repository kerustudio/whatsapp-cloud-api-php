<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Flows;

use KeruStudio\WhatsAppCloudApi\Support\Data;

final readonly class FlowAsset
{
    public function __construct(
        public string $name,
        public ?string $type,
        public ?string $downloadUrl,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $name = Data::string($data, 'name');

        return $name === null ? null : new self($name, Data::string($data, 'asset_type'), Data::string($data, 'download_url'));
    }
}

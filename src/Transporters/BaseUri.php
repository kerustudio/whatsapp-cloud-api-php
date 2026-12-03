<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Transporters;

final readonly class BaseUri
{
    public function __construct(
        private string $baseUri,
        private string $apiVersion,
    ) {}

    /**
     * @param  array<string, scalar>  $query
     */
    public function to(string $path, array $query = []): string
    {
        $uri = rtrim($this->baseUri, '/').'/'.$this->apiVersion.'/'.ltrim($path, '/');

        return $query === [] ? $uri : $uri.'?'.http_build_query($query);
    }
}

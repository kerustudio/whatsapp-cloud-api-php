<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Transporters;

/**
 * One Graph API request: a method, a path below the API version, and its query, JSON body
 * or multipart form.
 */
final readonly class Payload
{
    /**
     * @param  array<string, scalar>  $query
     * @param  array<string, mixed>|null  $body
     */
    private function __construct(
        public string $method,
        public string $path,
        public array $query = [],
        public ?array $body = null,
        public ?Multipart $multipart = null,
    ) {}

    /**
     * @param  array<string, scalar>  $query
     */
    public static function get(string $path, array $query = []): self
    {
        return new self('GET', $path, $query);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    public static function post(string $path, array $body): self
    {
        return new self('POST', $path, body: $body);
    }

    public static function upload(string $path, Multipart $multipart): self
    {
        return new self('POST', $path, multipart: $multipart);
    }

    /**
     * @param  array<string, scalar>  $query
     * @param  array<string, mixed>|null  $body  for bulk deletes, which name what to remove
     */
    public static function delete(string $path, array $query = [], ?array $body = null): self
    {
        return new self('DELETE', $path, $query, $body);
    }
}

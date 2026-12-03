<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Transporters;

use InvalidArgumentException;

/**
 * One Graph API request: a method, a path below the API version, and its query, JSON body,
 * multipart form or raw bytes.
 */
final readonly class Payload
{
    public const BEARER = 'Bearer';

    /**
     * The scheme Meta's Resumable Upload API documents for its `upload:` endpoints.
     */
    public const OAUTH = 'OAuth';

    /**
     * @param  array<string, scalar>  $query
     * @param  array<string, mixed>|null  $body
     * @param  resource|null  $binary
     * @param  array<string, string>  $headers
     */
    private function __construct(
        public string $method,
        public string $path,
        public array $query = [],
        public ?array $body = null,
        public ?Multipart $multipart = null,
        public mixed $binary = null,
        public array $headers = [],
        public string $authorizationScheme = self::BEARER,
    ) {}

    /**
     * @param  array<string, scalar>  $query
     */
    public static function get(string $path, array $query = []): self
    {
        return new self('GET', $path, $query);
    }

    /**
     * @param  array<string, mixed>|null  $body
     * @param  array<string, scalar>  $query
     */
    public static function post(string $path, ?array $body = null, array $query = []): self
    {
        return new self('POST', $path, $query, $body);
    }

    public static function upload(string $path, Multipart $multipart): self
    {
        return new self('POST', $path, multipart: $multipart);
    }

    /**
     * Posts raw bytes read from the stream's current position. The request takes the stream
     * over and closes it when done.
     *
     * @param  resource  $stream
     * @param  array<string, string>  $headers
     */
    public static function binary(string $path, $stream, array $headers = []): self
    {
        if (! is_resource($stream)) {
            throw new InvalidArgumentException('A binary payload needs an open stream.');
        }

        return new self('POST', $path, binary: $stream, headers: $headers);
    }

    /**
     * @param  array<string, scalar>  $query
     * @param  array<string, mixed>|null  $body  for bulk deletes, which name what to remove
     */
    public static function delete(string $path, array $query = [], ?array $body = null): self
    {
        return new self('DELETE', $path, $query, $body);
    }

    /**
     * The same request, authorised as `Authorization: <scheme> <token>`.
     */
    public function withAuthorizationScheme(string $scheme): self
    {
        return new self($this->method, $this->path, $this->query, $this->body, $this->multipart, $this->binary, $this->headers, $scheme);
    }
}

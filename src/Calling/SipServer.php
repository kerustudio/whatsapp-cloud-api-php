<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A SIP server that receives a number's calls. Its password is returned only when requested.
 */
final readonly class SipServer
{
    /**
     * @param  array<string, string>  $requestUriUserParams
     */
    private function __construct(
        public string $hostname,
        public ?int $port,
        public array $requestUriUserParams,
        public ?string $password,
    ) {}

    /**
     * @param  array<string, string>  $requestUriUserParams  Added to the request URI's user part, such as a trunk group: `['tgrp' => 'kololo']`.
     */
    public static function make(string $hostname, ?int $port = null, array $requestUriUserParams = []): self
    {
        if (trim($hostname) === '') {
            throw InvalidRequest::empty('SIP server hostname');
        }

        if ($port !== null && ($port < 1 || $port > 65535)) {
            throw InvalidRequest::outOfRange('SIP server port', $port, 1, 65535);
        }

        return new self($hostname, $port, $requestUriUserParams, null);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $hostname = Data::string($data, 'hostname');
        $params = Data::object($data, 'request_uri_user_params');

        return $hostname === null ? null : new self(
            $hostname,
            Data::int($data, 'port'),
            array_map(strval(...), array_filter($params, is_scalar(...))),
            Data::string($data, 'sip_user_password'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'hostname' => $this->hostname,
            'port' => $this->port,
            'request_uri_user_params' => $this->requestUriUserParams === [] ? null : $this->requestUriUserParams,
        ], static fn (mixed $value): bool => $value !== null);
    }

    public function __debugInfo(): array
    {
        return ['hostname' => $this->hostname, 'port' => $this->port, 'requestUriUserParams' => $this->requestUriUserParams, 'password' => $this->password === null ? null : '[hidden]'];
    }
}

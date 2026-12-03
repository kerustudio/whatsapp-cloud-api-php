<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Psr7\HttpFactory;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidConfiguration;
use KeruStudio\WhatsAppCloudApi\Transporters\BaseUri;
use KeruStudio\WhatsAppCloudApi\Transporters\HttpTransporter;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Builds a {@see Client}. Every `with…` method returns a new factory.
 */
final class Factory
{
    private ?string $accessToken = null;

    private ?string $phoneNumberId = null;

    private ?string $businessAccountId = null;

    private ?string $appId = null;

    private string $apiVersion = WhatsApp::DEFAULT_API_VERSION;

    private string $baseUri = WhatsApp::DEFAULT_BASE_URI;

    private ?ClientInterface $httpClient = null;

    private ?RequestFactoryInterface $requestFactory = null;

    private ?StreamFactoryInterface $streamFactory = null;

    /** @var array<string, string> */
    private array $headers = [];

    public function withAccessToken(string $accessToken): self
    {
        $factory = clone $this;
        $factory->accessToken = $accessToken;

        return $factory;
    }

    public function withPhoneNumberId(string $phoneNumberId): self
    {
        $factory = clone $this;
        $factory->phoneNumberId = $phoneNumberId;

        return $factory;
    }

    public function withBusinessAccountId(string $businessAccountId): self
    {
        $factory = clone $this;
        $factory->businessAccountId = $businessAccountId;

        return $factory;
    }

    /**
     * Your Meta app's ID, for the Resumable Upload API.
     */
    public function withAppId(string $appId): self
    {
        $factory = clone $this;
        $factory->appId = $appId;

        return $factory;
    }

    /**
     * A Graph API version such as `v27.0`.
     */
    public function withApiVersion(string $apiVersion): self
    {
        if (preg_match('/^v\d+\.\d+$/', $apiVersion) !== 1) {
            throw InvalidConfiguration::apiVersion($apiVersion);
        }

        $factory = clone $this;
        $factory->apiVersion = $apiVersion;

        return $factory;
    }

    public function withBaseUri(string $baseUri): self
    {
        $factory = clone $this;
        $factory->baseUri = $baseUri;

        return $factory;
    }

    /**
     * Any PSR-18 client. The PSR-17 factories default to Guzzle's when it is installed.
     */
    public function withHttpClient(
        ClientInterface $client,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ): self {
        $factory = clone $this;
        $factory->httpClient = $client;
        $factory->requestFactory = $requestFactory;
        $factory->streamFactory = $streamFactory;

        return $factory;
    }

    public function withHttpHeader(string $name, string $value): self
    {
        $factory = clone $this;
        $factory->headers[$name] = $value;

        return $factory;
    }

    public function make(): Client
    {
        if ($this->accessToken === null || $this->accessToken === '') {
            throw InvalidConfiguration::missing('access token');
        }

        if ($this->phoneNumberId === null || $this->phoneNumberId === '') {
            throw InvalidConfiguration::missing('phone number ID');
        }

        $guzzleFactory = $this->requestFactory instanceof RequestFactoryInterface && $this->streamFactory instanceof StreamFactoryInterface
            ? null
            : $this->guzzleFactory();

        $transporter = new HttpTransporter(
            $this->httpClient ?? $this->guzzle(),
            $this->requestFactory ?? $guzzleFactory ?? throw InvalidConfiguration::missingHttpClient(),
            $this->streamFactory ?? $guzzleFactory ?? throw InvalidConfiguration::missingHttpClient(),
            new BaseUri($this->baseUri, $this->apiVersion),
            $this->accessToken,
            $this->headers,
        );

        return new Client($transporter, $this->phoneNumberId, $this->businessAccountId, $this->appId);
    }

    private function guzzle(): ClientInterface
    {
        if (! class_exists(GuzzleClient::class)) {
            throw InvalidConfiguration::missingHttpClient();
        }

        return new GuzzleClient(['timeout' => 30, 'connect_timeout' => 10]);
    }

    private function guzzleFactory(): HttpFactory
    {
        if (! class_exists(HttpFactory::class)) {
            throw InvalidConfiguration::missingHttpClient();
        }

        return new HttpFactory;
    }
}

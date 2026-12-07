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
use SensitiveParameter;

/**
 * Builds a {@see Client} for a business phone number, or a {@see PartnerClient} for a Tech
 * Provider's or Solution Partner's app and business portfolio. Every `with…` method returns a
 * new factory.
 */
final class Factory
{
    private ?string $accessToken = null;

    private ?string $phoneNumberId = null;

    private ?string $businessAccountId = null;

    private ?string $appId = null;

    private ?string $appSecret = null;

    private ?string $businessId = null;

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
     * Your Meta app's ID, for the Resumable Upload API and the partner APIs.
     */
    public function withAppId(string $appId): self
    {
        $factory = clone $this;
        $factory->appId = $appId;

        return $factory;
    }

    /**
     * Your Meta app's secret, for exchanging Embedded Signup codes.
     */
    public function withAppSecret(#[SensitiveParameter] string $appSecret): self
    {
        $factory = clone $this;
        $factory->appSecret = $appSecret;

        return $factory;
    }

    /**
     * Your business portfolio's ID, for the partner APIs.
     */
    public function withBusinessId(string $businessId): self
    {
        $factory = clone $this;
        $factory->businessId = $businessId;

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
        if ($this->phoneNumberId === null || $this->phoneNumberId === '') {
            throw InvalidConfiguration::missing('phone number ID');
        }

        return new Client($this->transporter(), $this->phoneNumberId, $this->businessAccountId, $this->appId);
    }

    public function makePartner(): PartnerClient
    {
        return new PartnerClient($this->transporter(), $this->appId, $this->appSecret, $this->businessId);
    }

    private function transporter(): HttpTransporter
    {
        if ($this->accessToken === null || $this->accessToken === '') {
            throw InvalidConfiguration::missing('access token');
        }

        $guzzleFactory = $this->requestFactory instanceof RequestFactoryInterface && $this->streamFactory instanceof StreamFactoryInterface
            ? null
            : $this->guzzleFactory();

        return new HttpTransporter(
            $this->httpClient ?? $this->guzzle(),
            $this->requestFactory ?? $guzzleFactory ?? throw InvalidConfiguration::missingHttpClient(),
            $this->streamFactory ?? $guzzleFactory ?? throw InvalidConfiguration::missingHttpClient(),
            new BaseUri($this->baseUri, $this->apiVersion),
            $this->accessToken,
            $this->headers,
        );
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

<?php

declare(strict_types=1);

use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\HttpFactory;
use KeruStudio\WhatsAppCloudApi\Client;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidConfiguration;
use KeruStudio\WhatsAppCloudApi\Messages\Text;
use KeruStudio\WhatsAppCloudApi\WhatsApp;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;

it('builds a client with Guzzle when no HTTP client is given', function (): void {
    $client = WhatsApp::client('token', '106540352242922', '102290129340398');

    expect($client)->toBeInstanceOf(Client::class)
        ->and($client->phoneNumberId())->toBe('106540352242922')
        ->and($client->businessAccountId())->toBe('102290129340398');
});

it('needs an access token and a phone number ID', function (): void {
    WhatsApp::factory()->withPhoneNumberId('1')->make();
})->throws(InvalidConfiguration::class, 'access token');

it('needs a phone number ID', function (): void {
    WhatsApp::factory()->withAccessToken('token')->make();
})->throws(InvalidConfiguration::class, 'phone number ID');

it('rejects API versions that are not of the form v27.0', function (string $version): void {
    WhatsApp::factory()->withApiVersion($version);
})->with(['27.0', 'v27', 'latest', ''])->throws(InvalidConfiguration::class);

it('leaves the original factory untouched', function (): void {
    $factory = WhatsApp::factory();
    $factory->withAccessToken('token')->withPhoneNumberId('1');

    $factory->make();
})->throws(InvalidConfiguration::class);

it('defaults to Graph API v27.0 with a bearer token', function (): void {
    [$client, $graph] = fakeGraph([graphJson(sentMessage())]);

    $client->messages()->send(Text::to('16505551234')->body('Hi'));

    $request = $graph->request();
    expect((string) $request->getUri())->toBe('https://graph.facebook.com/v27.0/106540352242922/messages')
        ->and($request->getMethod())->toBe('POST')
        ->and($request->getHeaderLine('Authorization'))->toBe('Bearer test-token')
        ->and($request->getHeaderLine('Content-Type'))->toBe('application/json');
});

it('uses the PSR-17 factories it is given', function (): void {
    $factory = new class implements RequestFactoryInterface, StreamFactoryInterface
    {
        public int $requests = 0;

        private readonly HttpFactory $guzzle;

        public function __construct()
        {
            $this->guzzle = new HttpFactory;
        }

        public function createRequest(string $method, $uri): RequestInterface
        {
            $this->requests++;

            return $this->guzzle->createRequest($method, $uri);
        }

        public function createStream(string $content = ''): StreamInterface
        {
            return $this->guzzle->createStream($content);
        }

        public function createStreamFromFile(string $filename, string $mode = 'r'): StreamInterface
        {
            return $this->guzzle->createStreamFromFile($filename, $mode);
        }

        public function createStreamFromResource($resource): StreamInterface
        {
            return $this->guzzle->createStreamFromResource($resource);
        }
    };

    WhatsApp::factory()
        ->withAccessToken('token')
        ->withPhoneNumberId('1')
        ->withApiVersion('v26.0')
        ->withHttpClient(new Guzzle(['handler' => new MockHandler([graphJson(sentMessage())])]), $factory, $factory)
        ->make()
        ->messages()
        ->send(Text::to('16505551234')->body('Hi'));

    expect($factory->requests)->toBe(1);
});

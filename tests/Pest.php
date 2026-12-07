<?php

declare(strict_types=1);

use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use KeruStudio\WhatsAppCloudApi\Client;
use KeruStudio\WhatsAppCloudApi\PartnerClient;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\IncomingMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Notification;
use KeruStudio\WhatsAppCloudApi\Webhooks\Webhook;
use KeruStudio\WhatsAppCloudApi\WhatsApp;
use Psr\Http\Message\RequestInterface;

final class Graph
{
    /** @var list<array{request: RequestInterface}> */
    public array $history = [];

    public function __construct(public MockHandler $handler) {}

    public function request(int $index = 0): RequestInterface
    {
        return $this->history[$index]['request'];
    }

    /**
     * @return array<string, mixed>
     */
    public function body(int $index = 0): array
    {
        return json_decode((string) $this->request($index)->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<string, mixed>
     */
    public function query(int $index = 0): array
    {
        parse_str($this->request($index)->getUri()->getQuery(), $query);

        return $query;
    }
}

/**
 * A client whose Graph API answers with the given responses, recording every request.
 *
 * @param  list<Response|Throwable>  $responses
 * @return array{Client, Graph}
 */
function fakeGraph(array $responses): array
{
    $graph = new Graph(new MockHandler($responses));
    $stack = HandlerStack::create($graph->handler);
    $stack->push(Middleware::history($graph->history));

    $client = WhatsApp::factory()
        ->withAccessToken('test-token')
        ->withPhoneNumberId('106540352242922')
        ->withBusinessAccountId('102290129340398')
        ->withAppId('530117429394781')
        ->withHttpClient(new Guzzle(['handler' => $stack]))
        ->make();

    return [$client, $graph];
}

/**
 * A partner client whose Graph API answers with the given responses, recording every request.
 *
 * @param  list<Response|Throwable>  $responses
 * @return array{PartnerClient, Graph}
 */
function fakePartner(array $responses): array
{
    $graph = new Graph(new MockHandler($responses));
    $stack = HandlerStack::create($graph->handler);
    $stack->push(Middleware::history($graph->history));

    $partner = WhatsApp::factory()
        ->withAccessToken('test-token')
        ->withAppId('530117429394781')
        ->withAppSecret('test-app-secret')
        ->withBusinessId('506914307656634')
        ->withHttpClient(new Guzzle(['handler' => $stack]))
        ->makePartner();

    return [$partner, $graph];
}

/**
 * @param  array<string, mixed>  $data
 */
function graphJson(array $data, int $status = 200): Response
{
    return new Response($status, ['Content-Type' => 'application/json'], json_encode($data, JSON_THROW_ON_ERROR));
}

/**
 * @return array<string, mixed>
 */
function graphError(int $code, string $message = 'Error', ?int $subcode = null): array
{
    return ['error' => array_filter([
        'message' => $message,
        'type' => 'OAuthException',
        'code' => $code,
        'error_subcode' => $subcode,
        'error_data' => ['messaging_product' => 'whatsapp', 'details' => 'More detail'],
        'fbtrace_id' => 'Az8or2yhqkZfEZ-_4Qn_Bam',
    ], static fn (mixed $value): bool => $value !== null)];
}

/**
 * @return array<string, mixed>
 */
function sentMessage(string $id = 'wamid.HBgLMTY1MDM4Nzk0MzkVAgARGBJDQjZCMzlEQUE4OTJBMTE4RTUA'): array
{
    return [
        'messaging_product' => 'whatsapp',
        'contacts' => [['input' => '+16505551234', 'wa_id' => '16505551234']],
        'messages' => [['id' => $id]],
    ];
}

/**
 * A webhook payload from tests/Fixtures/webhooks: Meta's own samples from the docs, except
 * files ending in -from-template, which are built from the documented templates.
 */
function webhookFixture(string $name): string
{
    return (string) file_get_contents(__DIR__."/Fixtures/webhooks/{$name}.json");
}

function parsedWebhook(string $name): Notification
{
    return Webhook::parse(webhookFixture($name));
}

function firstMessage(string $name): IncomingMessage
{
    return parsedWebhook($name)->messages()[0];
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Transporters;

use JsonException;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Exceptions\TransporterException;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use SensitiveParameter;

final readonly class HttpTransporter implements TransporterContract
{
    /**
     * @param  array<string, string>  $headers
     */
    public function __construct(
        private ClientInterface $client,
        private RequestFactoryInterface $requests,
        private StreamFactoryInterface $streams,
        private BaseUri $baseUri,
        #[SensitiveParameter]
        private string $accessToken,
        private array $headers = [],
    ) {}

    public function request(Payload $payload): array
    {
        try {
            $response = $this->client->sendRequest($this->toRequest($payload));
        } catch (ClientExceptionInterface $exception) {
            throw new TransporterException($exception);
        }

        $status = $response->getStatusCode();
        $contents = (string) $response->getBody();

        try {
            $data = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw UnexpectedResponse::unreadable($status, $contents, $exception);
        }

        if (! is_array($data) || ($data !== [] && array_is_list($data))) {
            throw UnexpectedResponse::unreadable($status, $contents);
        }

        if (isset($data['error']) && is_array($data['error'])) {
            /** @var array<string, mixed> $error */
            $error = $data['error'];

            throw GraphException::from($error, $status);
        }

        if ($status >= 400) {
            throw UnexpectedResponse::unreadable($status, $contents);
        }

        /** @var array<string, mixed> $data */
        return $data;
    }

    private function toRequest(Payload $payload): RequestInterface
    {
        $request = $this->requests
            ->createRequest($payload->method, $this->baseUri->to($payload->path, $payload->query))
            ->withHeader('Authorization', 'Bearer '.$this->accessToken)
            ->withHeader('Accept', 'application/json');

        foreach ($this->headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        if ($payload->body === null) {
            return $request;
        }

        $json = json_encode($payload->body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return $request
            ->withHeader('Content-Type', 'application/json')
            ->withBody($this->streams->createStream($json));
    }
}

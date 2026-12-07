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
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use RuntimeException;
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
        $response = $this->send($this->toRequest($payload));
        $status = $response->getStatusCode();
        $contents = (string) $response->getBody();
        $data = $this->decode($status, $contents);

        $this->throwIfFailed($status, $contents, $data);

        return $data;
    }

    public function stream(string $url): StreamedResponse
    {
        $response = $this->send($this->authorised($this->requests->createRequest('GET', $url)));
        $status = $response->getStatusCode();

        if ($status >= 400) {
            $contents = (string) $response->getBody();

            $this->throwIfFailed($status, $contents, $this->decode($status, $contents));
        }

        $contentType = $response->getHeaderLine('Content-Type');

        return new StreamedResponse($response->getBody(), $contentType === '' ? null : $contentType);
    }

    private function send(RequestInterface $request): ResponseInterface
    {
        try {
            return $this->client->sendRequest($request);
        } catch (ClientExceptionInterface $exception) {
            throw new TransporterException($exception);
        }
    }

    /**
     * The response as an object. A bare list of objects, as some of Meta's endpoints document,
     * is read as Graph's `data` list.
     *
     * @return array<string, mixed>
     */
    private function decode(int $status, string $contents): array
    {
        try {
            $data = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw UnexpectedResponse::unreadable($status, $contents, $exception);
        }

        if (is_array($data) && $data !== [] && array_is_list($data) && array_filter($data, is_array(...)) === $data) {
            return ['data' => $data];
        }

        if (! is_array($data) || ($data !== [] && array_is_list($data))) {
            throw UnexpectedResponse::unreadable($status, $contents);
        }

        /** @var array<string, mixed> $data */
        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function throwIfFailed(int $status, string $contents, array $data): void
    {
        if (isset($data['error']) && is_array($data['error'])) {
            /** @var array<string, mixed> $error */
            $error = $data['error'];

            throw GraphException::from($error, $status, $data);
        }

        if ($status >= 400) {
            throw UnexpectedResponse::unreadable($status, $contents);
        }
    }

    private function toRequest(Payload $payload): RequestInterface
    {
        $request = $this->authorised(
            $this->requests->createRequest($payload->method, $this->baseUri->to($payload->path, $payload->query)),
            $payload->authorizationScheme,
        )->withHeader('Accept', 'application/json');

        foreach ($payload->headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        if (is_resource($payload->binary)) {
            return $request
                ->withHeader('Content-Type', 'application/octet-stream')
                ->withBody($this->streams->createStreamFromResource($payload->binary));
        }

        if ($payload->multipart instanceof Multipart) {
            return $request
                ->withHeader('Content-Type', $payload->multipart->contentType())
                ->withBody($this->streams->createStreamFromResource($this->multipartBody($payload->multipart)));
        }

        if ($payload->body === null) {
            return $request;
        }

        $json = json_encode($payload->body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return $request
            ->withHeader('Content-Type', 'application/json')
            ->withBody($this->streams->createStream($json));
    }

    private function authorised(RequestInterface $request, string $scheme = Payload::BEARER): RequestInterface
    {
        $request = $request->withHeader('Authorization', $scheme.' '.$this->accessToken);

        foreach ($this->headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        return $request;
    }

    /**
     * @return resource
     */
    private function multipartBody(Multipart $multipart)
    {
        $stream = fopen('php://temp', 'r+b');

        if ($stream === false) {
            throw new RuntimeException('Could not open a temporary stream for the upload.');
        }

        $multipart->writeTo($stream);

        return $stream;
    }
}

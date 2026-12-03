<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts;

use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Exceptions\TransporterException;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;
use KeruStudio\WhatsAppCloudApi\Transporters\StreamedResponse;

interface TransporterContract
{
    /**
     * Sends the payload and returns the decoded JSON object.
     *
     * @return array<string, mixed>
     *
     * @throws GraphException when the Graph API answers with an error
     * @throws TransporterException when the request could not be sent
     * @throws UnexpectedResponse when the response is not a JSON object
     */
    public function request(Payload $payload): array;

    /**
     * Fetches an absolute URL with the access token and returns the body unread, for
     * downloads. Only call it with URLs Meta gave you: the token goes with the request.
     *
     * @throws GraphException when the server answers with a Graph API error
     * @throws TransporterException when the request could not be sent
     * @throws UnexpectedResponse when the server fails without a Graph API error
     */
    public function stream(string $url): StreamedResponse;
}

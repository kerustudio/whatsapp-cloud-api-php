<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts;

use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Exceptions\TransporterException;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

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
}

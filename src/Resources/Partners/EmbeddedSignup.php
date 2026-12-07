<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources\Partners;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\EmbeddedSignupContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidConfiguration;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\TokenDetails;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;
use SensitiveParameter;

/**
 * The server side of Embedded Signup. The code the flow returns lasts 5 minutes, and exchanging
 * it with the app's secret gives a business integration system user token for the customer's
 * business.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/embedded-signup/implementation
 */
final readonly class EmbeddedSignup implements EmbeddedSignupContract
{
    public function __construct(
        private TransporterContract $transporter,
        private string $appId,
        #[SensitiveParameter] private ?string $appSecret,
    ) {}

    /**
     * @throws InvalidConfiguration when the client has no app secret
     */
    public function exchangeCode(#[SensitiveParameter] string $code): string
    {
        $appSecret = $this->appSecret ?? throw InvalidConfiguration::appSecretRequired('Exchanging Embedded Signup codes');

        $data = $this->transporter->request(Payload::get('oauth/access_token', [
            'client_id' => $this->appId,
            'client_secret' => $appSecret,
            'code' => Guard::filled($code, 'code'),
        ]));

        return Data::string($data, 'access_token') ?? throw UnexpectedResponse::missing('access token', $data);
    }

    public function debugToken(#[SensitiveParameter] string $token): TokenDetails
    {
        $data = $this->transporter->request(Payload::get('debug_token', ['input_token' => Guard::filled($token, 'token')]));

        return TokenDetails::from(Data::object($data, 'data'));
    }
}

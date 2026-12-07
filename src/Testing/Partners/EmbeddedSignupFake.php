<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing\Partners;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\EmbeddedSignupContract;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\TokenDetails;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Testing\FakeErrors;
use SensitiveParameter;

/**
 * Exchanges the codes a test gives {@see withCode()}, each for its token and the business
 * accounts the customer shared. Any other code is refused, as an expired one is.
 */
final class EmbeddedSignupFake implements EmbeddedSignupContract
{
    /** @var array<string, array{token: string, businessAccountIds: list<string>}> */
    private array $codes = [];

    /** @var array<string, list<string>> */
    private array $tokens = [];

    /**
     * @param  list<string>  $businessAccountIds  newest first
     */
    public function withCode(string $code, #[SensitiveParameter] string $token, array $businessAccountIds = []): self
    {
        $this->codes[$code] = ['token' => $token, 'businessAccountIds' => $businessAccountIds];

        return $this;
    }

    public function exchangeCode(#[SensitiveParameter] string $code): string
    {
        $exchange = $this->codes[Guard::filled($code, 'code')] ?? throw FakeErrors::invalidParameter('The code is invalid or has expired.');

        unset($this->codes[$code]);
        $this->tokens[$exchange['token']] = $exchange['businessAccountIds'];

        return $exchange['token'];
    }

    /**
     * A token from an exchange is valid and grants its business accounts. Any other is invalid.
     */
    public function debugToken(#[SensitiveParameter] string $token): TokenDetails
    {
        $businessAccountIds = $this->tokens[Guard::filled($token, 'token')] ?? null;

        if ($businessAccountIds === null) {
            return new TokenDetails(false, null, null, null, null, [], []);
        }

        $scopes = ['whatsapp_business_management', 'whatsapp_business_messaging'];

        return new TokenDetails(true, 'fake-app', 'SYSTEM_USER', 'fake-system-user', null, $scopes, array_fill_keys($scopes, $businessAccountIds));
    }
}

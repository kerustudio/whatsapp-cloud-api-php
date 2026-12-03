<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Templates;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * The value for one of a template's buttons, addressed by its position (0 to 9) in the
 * template. Buttons without variables, such as phone number buttons, need no value.
 */
final readonly class TemplateButton
{
    public const MAX_INDEX = 9;

    public const MAX_COUPON_CODE_LENGTH = 20;

    /**
     * @param  array<string, mixed>  $parameter
     */
    private function __construct(
        public string $subType,
        public int $index,
        private array $parameter,
    ) {
        if ($index < 0 || $index > self::MAX_INDEX) {
            throw InvalidMessage::invalid('button index', 'must be between 0 and '.self::MAX_INDEX);
        }
    }

    /**
     * The payload WhatsApp returns in the webhook when the quick reply is tapped.
     */
    public static function quickReply(int $index, string $payload): self
    {
        return new self('quick_reply', $index, ['type' => 'payload', 'payload' => Assert::filled($payload, 'quick reply payload')]);
    }

    /**
     * Fills the variable at the end of a URL button. The value is percent-encoded, as Meta
     * requires; use {@see encodedUrl()} for a value that is encoded already.
     */
    public static function url(int $index, string $value, ?string $name = null): self
    {
        return self::encodedUrl($index, rawurlencode($value), $name);
    }

    public static function encodedUrl(int $index, string $value, ?string $name = null): self
    {
        $parameter = ['type' => 'text'];

        if ($name !== null) {
            $parameter['parameter_name'] = Assert::filled($name, 'parameter name');
        }

        return new self('url', $index, [...$parameter, 'text' => Assert::filled($value, 'URL button value')]);
    }

    /**
     * The code a copy code button puts on the clipboard. Limited-time offer templates allow
     * 15 characters; coupon templates allow 20.
     */
    public static function copyCode(int $index, string $code): self
    {
        return new self('copy_code', $index, ['type' => 'coupon_code', 'coupon_code' => Assert::text($code, self::MAX_COUPON_CODE_LENGTH, 'coupon code')]);
    }

    /**
     * The one-time password of an authentication template, for its copy code or one-tap button.
     */
    public static function oneTimePassword(string $code, int $index = 0): self
    {
        return new self('url', $index, ['type' => 'text', 'text' => Assert::text($code, 15, 'one-time password')]);
    }

    /**
     * Opens the template's flow with your token and the first screen's data.
     *
     * @param  array<string, mixed>  $data
     */
    public static function flow(int $index, ?string $token = null, array $data = []): self
    {
        $action = [];

        if ($token !== null) {
            $action['flow_token'] = Assert::filled($token, 'flow token');
        }

        if ($data !== []) {
            $action['flow_action_data'] = $data;
        }

        return new self('flow', $index, ['type' => 'action', 'action' => (object) $action]);
    }

    /**
     * @return array{type: string, sub_type: string, index: string, parameters: list<array<string, mixed>>}
     */
    public function toArray(): array
    {
        return ['type' => 'button', 'sub_type' => $this->subType, 'index' => (string) $this->index, 'parameters' => [$this->parameter]];
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json;

use JsonSerializable;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;

/**
 * What tapping a footer, link or opt-in, or picking an option, does.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/flows/guides/flowjson#actions
 */
final readonly class Action implements JsonSerializable
{
    public const NAVIGATE = 'navigate';

    public const COMPLETE = 'complete';

    public const DATA_EXCHANGE = 'data_exchange';

    public const UPDATE_DATA = 'update_data';

    public const OPEN_URL = 'open_url';

    /**
     * @param  array<string, mixed>  $fields
     */
    private function __construct(
        public string $name,
        private array $fields,
    ) {}

    /**
     * Opens another screen, which receives the payload as its `data`. Not for a terminal
     * screen's footer: the flow would never finish.
     *
     * @param  array<string, mixed>  $payload  values or expressions: `['name' => Expression::form('name')]`
     */
    public static function navigate(string $screen, array $payload = []): self
    {
        return new self(self::NAVIGATE, ['next' => ['type' => 'screen', 'name' => $screen], 'payload' => $payload]);
    }

    /**
     * Ends the flow and sends the payload, with the flow token, to your webhook. Keep it to
     * what the user entered.
     *
     * @param  array<string, mixed>  $payload
     */
    public static function complete(array $payload = []): self
    {
        return new self(self::COMPLETE, ['payload' => $payload]);
    }

    /**
     * Sends the payload to your flow endpoint, which answers with the next screen.
     *
     * @param  array<string, mixed>  $payload
     */
    public static function dataExchange(array $payload = []): self
    {
        return new self(self::DATA_EXCHANGE, ['payload' => $payload]);
    }

    /**
     * Changes this screen's data at once, such as the options of a second dropdown.
     *
     * @param  array<string, mixed>  $payload  screen data fields and their new values
     */
    public static function updateData(array $payload): self
    {
        if ($payload === []) {
            throw InvalidRequest::empty('update_data payload');
        }

        return new self(self::UPDATE_DATA, ['payload' => $payload]);
    }

    /**
     * Opens a web page in the phone's browser.
     */
    public static function openUrl(string $url): self
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw InvalidRequest::invalid("URL [{$url}]", 'is not a valid URL');
        }

        return new self(self::OPEN_URL, ['url' => $url]);
    }

    /**
     * Refuses actions the component doesn't support.
     *
     * @internal
     */
    public function allowedOn(string $component, string ...$names): self
    {
        if (! in_array($this->name, $names, true)) {
            throw InvalidRequest::invalid("{$component} action [{$this->name}]", 'must be one of: '.implode(', ', $names));
        }

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $fields = $this->fields;

        if (array_key_exists('payload', $fields)) {
            $fields['payload'] = (object) Value::render($fields['payload']);
        }

        return ['name' => $this->name, ...$fields];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}

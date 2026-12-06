<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\Concerns\HasFooter;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * Opens a WhatsApp Flow from a button. Identify the flow by ID or name, and either open a
 * screen with initial data (navigate) or let your endpoint pick the first screen (data_exchange).
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/flows/guides/sendingaflow
 */
final class Flow extends InteractiveMessage
{
    use HasFooter;

    private const MESSAGE_VERSION = '3';

    /** @var array{flow_id: string}|array{flow_name: string}|null */
    private ?array $flow = null;

    private ?string $cta = null;

    private ?string $token = null;

    private bool $draft = false;

    private bool $dataExchange = false;

    private ?string $screen = null;

    /** @var array<string, mixed> */
    private array $data = [];

    /**
     * Flows take a text header only.
     */
    public function header(string $text): self
    {
        $message = clone $this;
        $message->header = Header::text($text);

        return $message;
    }

    public function flowId(string $id): self
    {
        $message = clone $this;
        $message->flow = ['flow_id' => Assert::filled($id, 'flow ID')];

        return $message;
    }

    /**
     * Messages that name the flow break when the flow is renamed, unlike those sent with {@see
     * flowId()}.
     */
    public function flowName(string $name): self
    {
        $message = clone $this;
        $message->flow = ['flow_name' => Assert::filled($name, 'flow name')];

        return $message;
    }

    /**
     * The button text. Meta advises at most 30 characters and no emoji.
     */
    public function cta(string $text): self
    {
        $message = clone $this;
        $message->cta = Assert::filled($text, 'flow button text');

        return $message;
    }

    /**
     * Your identifier for this flow session, sent back to your endpoint and in the reply.
     */
    public function token(string $token): self
    {
        $message = clone $this;
        $message->token = Assert::filled($token, 'flow token');

        return $message;
    }

    /**
     * Sends the flow in draft mode, for testing unpublished flows.
     */
    public function draft(bool $draft = true): self
    {
        $message = clone $this;
        $message->draft = $draft;

        return $message;
    }

    /**
     * Opens the given entry screen, optionally with its initial data.
     *
     * @param  array<string, mixed>  $data
     */
    public function navigate(string $screen, array $data = []): self
    {
        $message = clone $this;
        $message->dataExchange = false;
        $message->screen = Assert::filled($screen, 'flow screen');
        $message->data = $data;

        return $message;
    }

    /**
     * Asks your flow endpoint for the first screen when the user opens the flow.
     */
    public function dataExchange(): self
    {
        $message = clone $this;
        $message->dataExchange = true;
        $message->screen = null;
        $message->data = [];

        return $message;
    }

    protected function interactiveType(): string
    {
        return 'flow';
    }

    protected function action(): array
    {
        if ($this->flow === null) {
            throw InvalidMessage::missing('flow ID or name', $this);
        }

        if ($this->cta === null) {
            throw InvalidMessage::missing('button text', $this);
        }

        $parameters = ['flow_message_version' => self::MESSAGE_VERSION, ...$this->flow, 'flow_cta' => $this->cta];

        if ($this->token !== null) {
            $parameters['flow_token'] = $this->token;
        }

        if ($this->draft) {
            $parameters['mode'] = 'draft';
        }

        if ($this->dataExchange) {
            $parameters['flow_action'] = 'data_exchange';
        } elseif ($this->screen !== null) {
            $parameters['flow_action'] = 'navigate';
            $parameters['flow_action_payload'] = $this->data === []
                ? ['screen' => $this->screen]
                : ['screen' => $this->screen, 'data' => $this->data];
        }

        return ['name' => 'flow', 'parameters' => $parameters];
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\WelcomeSequencesContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Responses\WelcomeSequences\WelcomeSequenceInfo;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;
use KeruStudio\WhatsAppCloudApi\WelcomeSequences\WelcomeSequence;

/**
 * The business account's welcome message sequences for Click to WhatsApp ads. An ad names its
 * sequence by ID in the Marketing API, as `partner_app_welcome_message_flow_id`.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/ctwa/welcome-message-sequences
 */
final readonly class WelcomeSequences implements WelcomeSequencesContract
{
    public function __construct(
        private TransporterContract $transporter,
        private string $businessAccountId,
    ) {}

    /**
     * Stores a sequence, and returns its ID.
     */
    public function create(string $name, WelcomeSequence $sequence): string
    {
        $data = $this->transporter->request(Payload::post($this->path(), [
            'name' => Guard::filled($name, 'welcome sequence name'),
            'welcome_message_sequence' => $this->encode($sequence),
        ]));

        return Data::id($data, 'sequence_id') ?? throw UnexpectedResponse::missing('sequence_id', $data);
    }

    /**
     * Changes the name or content given. The rest stays as it is.
     */
    public function update(string $id, ?string $name = null, ?WelcomeSequence $sequence = null): void
    {
        if ($name === null && ! $sequence instanceof WelcomeSequence) {
            throw InvalidRequest::invalid('welcome sequence update', 'changes nothing');
        }

        $body = ['sequence_id' => Guard::filled($id, 'welcome sequence ID')];

        if ($name !== null) {
            $body['name'] = Guard::filled($name, 'welcome sequence name');
        }

        if ($sequence instanceof WelcomeSequence) {
            $body['welcome_message_sequence'] = $this->encode($sequence);
        }

        $this->transporter->request(Payload::post($this->path(), $body));
    }

    public function retrieve(string $id): WelcomeSequenceInfo
    {
        $data = $this->transporter->request(Payload::get($this->path(), ['sequence_id' => Guard::filled($id, 'welcome sequence ID')]));

        return WelcomeSequenceInfo::from(Data::objects($data, 'data')[0] ?? []) ?? throw UnexpectedResponse::missing('welcome message sequence', $data);
    }

    /**
     * @return list<WelcomeSequenceInfo>
     */
    public function list(?int $limit = null): array
    {
        Guard::positive($limit, 'page size');

        $data = $this->transporter->request(Payload::get($this->path(), $limit === null ? [] : ['limit' => $limit]));

        return array_values(array_filter(array_map(WelcomeSequenceInfo::from(...), Data::objects($data, 'data'))));
    }

    public function delete(string $id): void
    {
        $this->transporter->request(Payload::delete($this->path(), ['sequence_id' => Guard::filled($id, 'welcome sequence ID')]));
    }

    private function encode(WelcomeSequence $sequence): string
    {
        return json_encode($sequence->toArray(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function path(): string
    {
        return $this->businessAccountId.'/welcome_message_sequences';
    }
}

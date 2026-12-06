<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use JsonSerializable;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\FlowsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Flows\FlowCategory;
use KeruStudio\WhatsAppCloudApi\Flows\FlowJson;
use KeruStudio\WhatsAppCloudApi\Responses\Flows\FlowAsset;
use KeruStudio\WhatsAppCloudApi\Responses\Flows\FlowCreation;
use KeruStudio\WhatsAppCloudApi\Responses\Flows\FlowInfo;
use KeruStudio\WhatsAppCloudApi\Responses\Flows\FlowMigration;
use KeruStudio\WhatsAppCloudApi\Responses\Flows\FlowPreview;
use KeruStudio\WhatsAppCloudApi\Responses\Flows\FlowValidationError;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Attachment;
use KeruStudio\WhatsAppCloudApi\Transporters\Multipart;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * The flows of a WhatsApp Business Account: build, preview, publish and retire them.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/flows/guides/flowsapi
 */
final readonly class Flows implements FlowsContract
{
    public const MAX_FLOWS_PER_MIGRATION = 100;

    public function __construct(
        private TransporterContract $transporter,
        private string $businessAccountId,
    ) {}

    /**
     * @return Page<FlowInfo>
     */
    public function list(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::positive($limit, 'page size');

        $data = $this->transporter->request(Payload::get(
            $this->businessAccountId.'/flows',
            ['fields' => FlowInfo::LIST_FIELDS, ...Page::query($limit, $after, $before)],
        ));

        return Page::from($data, Data::objects($data, 'data'), FlowInfo::from(...));
    }

    /**
     * A flow with its versions, endpoint and health. Give a phone number ID to check that the
     * flow can be sent from that number.
     */
    public function retrieve(string $flowId, ?string $healthForPhoneNumberId = null): FlowInfo
    {
        $fields = FlowInfo::FIELDS;

        if ($healthForPhoneNumberId !== null) {
            $fields = str_replace('health_status', 'health_status.phone_number('.$this->id($healthForPhoneNumberId, 'phone number ID').')', $fields);
        }

        $data = $this->transporter->request(Payload::get($this->id($flowId), ['fields' => $fields]));

        return FlowInfo::from($data) ?? throw UnexpectedResponse::missing('flow ID', $data);
    }

    /**
     * Creates a draft flow, or a published one when given a valid Flow JSON and `publish`.
     * Since Flow JSON 3.0 the endpoint URI is set here rather than in the JSON.
     *
     * @param  list<FlowCategory>  $categories  at least one
     * @param  string|array<string, mixed>|JsonSerializable|null  $flowJson
     */
    public function create(string $name, array $categories, string|array|JsonSerializable|null $flowJson = null, bool $publish = false, ?string $cloneFlowId = null, ?string $endpointUri = null): FlowCreation
    {
        if ($publish && $flowJson === null) {
            throw InvalidRequest::invalid('flow', 'can only be published on creation with its Flow JSON');
        }

        $body = ['name' => Guard::filled($name, 'flow name'), 'categories' => $this->categories($categories)];

        if ($flowJson !== null) {
            $body['flow_json'] = FlowJson::encode($flowJson);
        }

        if ($publish) {
            $body['publish'] = true;
        }

        if ($cloneFlowId !== null) {
            $body['clone_flow_id'] = $this->id($cloneFlowId, 'flow ID to clone');
        }

        if ($endpointUri !== null) {
            $body['endpoint_uri'] = $this->endpoint($endpointUri);
        }

        return FlowCreation::from($this->transporter->request(Payload::post($this->businessAccountId.'/flows', $body)));
    }

    /**
     * Changes a flow's name, categories, endpoint or connected Meta app. Flows with an
     * endpoint need an app connected. A published flow goes back to draft until published
     * again.
     *
     * @param  list<FlowCategory>|null  $categories  at least one when given
     */
    public function update(string $flowId, ?string $name = null, ?array $categories = null, ?string $endpointUri = null, ?string $applicationId = null): void
    {
        $body = [];

        if ($name !== null) {
            $body['name'] = Guard::filled($name, 'flow name');
        }

        if ($categories !== null) {
            $body['categories'] = $this->categories($categories);
        }

        if ($endpointUri !== null) {
            $body['endpoint_uri'] = $this->endpoint($endpointUri);
        }

        if ($applicationId !== null) {
            $body['application_id'] = $this->id($applicationId, 'application ID');
        }

        if ($body === []) {
            throw InvalidRequest::invalid('flow update', 'changes nothing');
        }

        $this->transporter->request(Payload::post($this->id($flowId), $body));
    }

    /**
     * Replaces a flow's Flow JSON and returns the problems Meta found in it, if any. A
     * published flow goes back to draft until published again; messages already sent keep
     * the version they were sent with. Some older flows can't be edited: clone them instead.
     *
     * @param  string|array<string, mixed>|JsonSerializable  $flowJson
     * @return list<FlowValidationError>
     */
    public function updateJson(string $flowId, string|array|JsonSerializable $flowJson): array
    {
        $multipart = new Multipart(
            ['name' => 'flow.json', 'asset_type' => 'FLOW_JSON'],
            ['file' => new Attachment('flow.json', 'application/json', FlowJson::encode($flowJson))],
        );

        return FlowValidationError::listFrom($this->transporter->request(Payload::upload($this->id($flowId).'/assets', $multipart)));
    }

    /**
     * A public link to try the flow, kept for 30 days. Invalidating replaces it with a new one.
     */
    public function preview(string $flowId, bool $invalidate = false): FlowPreview
    {
        $data = $this->transporter->request(Payload::get($this->id($flowId), [
            'fields' => 'preview.invalidate('.($invalidate ? 'true' : 'false').')',
        ]));

        return FlowPreview::from(Data::object($data, 'preview'));
    }

    /**
     * The flow's assets, such as its `flow.json`, with download links.
     *
     * @return Page<FlowAsset>
     */
    public function assets(string $flowId): Page
    {
        $data = $this->transporter->request(Payload::get($this->id($flowId).'/assets'));

        return Page::from($data, Data::objects($data, 'data'), FlowAsset::from(...));
    }

    /**
     * Publishes a draft flow once its validation errors and Meta's publishing checks pass. A
     * published flow can't be deleted, only edited or deprecated.
     */
    public function publish(string $flowId): void
    {
        $this->transporter->request(Payload::post($this->id($flowId).'/publish'));
    }

    /**
     * Retires a published flow so it can no longer be sent or opened. This can't be undone.
     */
    public function deprecate(string $flowId): void
    {
        $this->transporter->request(Payload::post($this->id($flowId).'/deprecate'));
    }

    /**
     * Deletes a draft flow. Published flows can only be deprecated.
     */
    public function delete(string $flowId): void
    {
        $this->transporter->request(Payload::delete($this->id($flowId)));
    }

    /**
     * Copies flows from another WhatsApp Business Account of the same business into this one:
     * those named, up to 100, or all of them. Copies get new IDs and keep their status.
     */
    public function migrate(string $sourceBusinessAccountId, string ...$flowNames): FlowMigration
    {
        $query = ['source_waba_id' => $this->id($sourceBusinessAccountId, 'source WhatsApp Business Account ID')];

        if ($flowNames !== []) {
            Guard::count($flowNames, 1, self::MAX_FLOWS_PER_MIGRATION, 'flow names');

            $query['source_flow_names'] = json_encode(
                array_map(static fn (string $name): string => Guard::filled($name, 'flow name'), array_values($flowNames)),
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
            );
        }

        return FlowMigration::from($this->transporter->request(Payload::post($this->businessAccountId.'/migrate_flows', query: $query)));
    }

    private function id(string $id, string $field = 'flow ID'): string
    {
        if (preg_match('/^\d+$/', $id) !== 1) {
            throw InvalidRequest::invalid("{$field} [{$id}]", 'is not numeric');
        }

        return $id;
    }

    /**
     * @param  list<FlowCategory>  $categories
     * @return list<string>
     */
    private function categories(array $categories): array
    {
        if ($categories === []) {
            throw InvalidRequest::invalid('flow categories', 'need at least one category');
        }

        return array_values(array_unique(array_map(static fn (FlowCategory $category): string => $category->value, $categories)));
    }

    private function endpoint(string $endpointUri): string
    {
        if (filter_var($endpointUri, FILTER_VALIDATE_URL) === false || ! str_starts_with($endpointUri, 'https://')) {
            throw InvalidRequest::invalid("endpoint URI [{$endpointUri}]", 'must be an https URL');
        }

        return $endpointUri;
    }
}

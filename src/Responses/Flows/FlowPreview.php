<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Flows;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A public link to try the flow in a browser, valid for 30 days. Anyone with it can open the
 * flow, so share it only with people meant to see it.
 */
final readonly class FlowPreview
{
    public function __construct(
        public string $url,
        public ?DateTimeImmutable $expiresAt,
    ) {}

    /**
     * @param  array<string, mixed>  $data  the `preview` object
     *
     * @throws UnexpectedResponse when Meta's answer has no preview URL
     */
    public static function from(array $data): self
    {
        return new self(
            Data::string($data, 'preview_url') ?? throw UnexpectedResponse::missing('preview URL', $data),
            Data::time($data, 'expires_at'),
        );
    }

    /**
     * The link with the interactive preview turned on, as Meta documents its URL parameters.
     *
     * @param  array<string, mixed>|null  $data  the first screen's data, for a flow that starts by navigating
     */
    public function interactive(?string $flowToken = null, ?string $screen = null, ?array $data = null, ?string $phoneNumber = null, bool $debug = false): string
    {
        $query = ['interactive' => 'true'];

        if ($flowToken !== null) {
            $query['flow_token'] = $flowToken;
        }

        if ($screen === null) {
            $query['flow_action'] = 'data_exchange';
        } else {
            $query['flow_action'] = 'navigate';
            $query['flow_action_payload'] = json_encode(['screen' => $screen, 'data' => (object) ($data ?? [])], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        if ($phoneNumber !== null) {
            $query['phone_number'] = $phoneNumber;
        }

        if ($debug) {
            $query['debug'] = 'true';
        }

        return $this->url.(str_contains($this->url, '?') ? '&' : '?').http_build_query($query, encoding_type: PHP_QUERY_RFC3986);
    }
}

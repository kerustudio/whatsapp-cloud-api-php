<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Templates;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * How two templates compare: their IDs from the lower block rate (blocks per send) to the
 * higher, how often each was sent, and each one's top reason for being blocked, such as
 * `SPAM` or `NO_LONGER_NEEDED`.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/template-comparison#response-contents
 */
final readonly class TemplateComparison
{
    /**
     * @param  list<string>  $byBlockRate
     * @param  array<string, int>  $sends
     * @param  array<string, string>  $topBlockReasons
     */
    public function __construct(
        public array $byBlockRate,
        public array $sends,
        public array $topBlockReasons,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $byBlockRate = [];
        $sends = [];
        $reasons = [];

        foreach (Data::objects($data, 'data') as $metric) {
            match (Data::string($metric, 'metric')) {
                'BLOCK_RATE' => $byBlockRate = Data::strings($metric, 'order_by_relative_metric'),
                'MESSAGE_SENDS' => $sends = self::values($metric, 'number_values', Data::int(...)),
                'TOP_BLOCK_REASON' => $reasons = self::values($metric, 'string_values', Data::string(...)),
                default => null,
            };
        }

        return new self($byBlockRate, $sends, $reasons);
    }

    /**
     * The template blocked least often for how often it was sent.
     */
    public function lowerBlockRate(): ?string
    {
        return $this->byBlockRate[0] ?? null;
    }

    /**
     * @template T of int|string
     *
     * @param  array<string, mixed>  $metric
     * @param  callable(array<string, mixed>, string): ?T  $read
     * @return array<string, T>
     */
    private static function values(array $metric, string $key, callable $read): array
    {
        $values = [];

        foreach (Data::objects($metric, $key) as $pair) {
            $templateId = Data::id($pair, 'key');
            $value = $read($pair, 'value');

            if ($templateId !== null && $value !== null) {
                $values[$templateId] = $value;
            }
        }

        return $values;
    }
}

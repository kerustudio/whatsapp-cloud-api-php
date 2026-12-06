<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * One page of a list. {@see $after} is the cursor for the next page, and {@see $hasMore} tells
 * whether there is one.
 *
 * @template T
 *
 * @see https://developers.facebook.com/docs/graph-api/results
 */
final readonly class Page
{
    /**
     * @param  list<T>  $items
     */
    public function __construct(
        public array $items,
        public ?string $before,
        public ?string $after,
        public bool $hasMore,
    ) {}

    /**
     * @template U
     *
     * @param  array<string, mixed>  $response
     * @param  list<array<string, mixed>>  $rows
     * @param  callable(array<string, mixed>): ?U  $map  returns null to skip a row it can't read
     * @return self<U>
     */
    public static function from(array $response, array $rows, callable $map): self
    {
        $items = [];

        foreach ($rows as $row) {
            $item = $map($row);

            if ($item !== null) {
                $items[] = $item;
            }
        }

        $paging = Data::object($response, 'paging');
        $cursors = Data::object($paging, 'cursors');

        return new self($items, Data::string($cursors, 'before'), Data::string($cursors, 'after'), Data::string($paging, 'next') !== null);
    }

    /**
     * The query for a page request, leaving out what wasn't given.
     *
     * @return array<string, int|string>
     */
    public static function query(?int $limit, ?string $after, ?string $before): array
    {
        return array_filter(
            ['limit' => $limit, 'after' => $after, 'before' => $before],
            static fn (int|string|null $value): bool => $value !== null,
        );
    }
}

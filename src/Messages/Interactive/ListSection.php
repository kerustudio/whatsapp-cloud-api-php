<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

final readonly class ListSection
{
    /** @var list<ListRow> */
    public array $rows;

    public function __construct(
        public string $title,
        ListRow ...$rows,
    ) {
        Assert::text($title, 24, 'section title');
        Assert::count($rows, 1, ListMessage::MAX_ROWS, 'rows in a section');

        $this->rows = array_values($rows);
    }

    /**
     * @return array{title: string, rows: list<array{id: string, title: string, description?: string}>}
     */
    public function toArray(): array
    {
        return ['title' => $this->title, 'rows' => array_map(static fn (ListRow $row): array => $row->toArray(), $this->rows)];
    }
}

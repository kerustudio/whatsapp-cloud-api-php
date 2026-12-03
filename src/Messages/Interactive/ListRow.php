<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

final readonly class ListRow
{
    public function __construct(
        public string $id,
        public string $title,
        public ?string $description = null,
    ) {
        Assert::text($id, 200, 'row ID');
        Assert::text($title, 24, 'row title');

        if ($description !== null) {
            Assert::text($description, 72, 'row description');
        }
    }

    /**
     * @return array{id: string, title: string, description?: string}
     */
    public function toArray(): array
    {
        $row = ['id' => $this->id, 'title' => $this->title];

        if ($this->description !== null) {
            $row['description'] = $this->description;
        }

        return $row;
    }
}

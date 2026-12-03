<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The changes for one WhatsApp Business Account.
 */
final readonly class Entry
{
    /**
     * @param  list<Change>  $changes
     */
    public function __construct(
        public ?string $businessAccountId,
        public array $changes,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $changes = [];

        foreach (Data::objects($data, 'changes') as $change) {
            $field = Data::string($change, 'field');

            if ($field !== null) {
                $changes[] = Change::from($field, Data::object($change, 'value'));
            }
        }

        return new self(Data::string($data, 'id'), $changes);
    }
}

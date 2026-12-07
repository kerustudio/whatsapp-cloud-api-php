<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Partners;

use KeruStudio\WhatsAppCloudApi\Partners\MigrationStatus;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A request to move a business account onto a multi-partner solution, or off one to an app.
 * The status stays as sent, and {@see status()} reads the known ones.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/support/adding-waba-to-mps
 */
final readonly class MigrationIntent
{
    public function __construct(
        public string $id,
        public ?string $statusValue,
        public ?string $solutionId = null,
        public ?string $destinationBusinessAccountId = null,
        public ?string $sourceBusinessAccountId = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $id = Data::id($data, 'id');

        if ($id === null) {
            return null;
        }

        return new self(
            $id,
            Data::string($data, 'status'),
            Data::id(Data::object($data, 'solution'), 'id'),
            Data::id(Data::object($data, 'destination_waba'), 'id'),
            Data::id(Data::object($data, 'waba'), 'id'),
        );
    }

    public function status(): ?MigrationStatus
    {
        return MigrationStatus::tryFrom($this->statusValue ?? '');
    }
}

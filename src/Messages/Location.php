<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;

final class Location extends Message
{
    private ?float $latitude = null;

    private ?float $longitude = null;

    private ?string $name = null;

    private ?string $address = null;

    public function at(float $latitude, float $longitude): self
    {
        if (! ($latitude >= -90 && $latitude <= 90 && $longitude >= -180 && $longitude <= 180)) {
            throw InvalidMessage::invalid('location', sprintf('[%.15g, %.15g] is not a latitude and longitude', $latitude, $longitude));
        }

        $message = clone $this;
        $message->latitude = $latitude;
        $message->longitude = $longitude;

        return $message;
    }

    public function name(string $name): self
    {
        $message = clone $this;
        $message->name = $name;

        return $message;
    }

    public function address(string $address): self
    {
        $message = clone $this;
        $message->address = $address;

        return $message;
    }

    public function type(): string
    {
        return 'location';
    }

    protected function content(): array
    {
        if ($this->latitude === null || $this->longitude === null) {
            throw InvalidMessage::missing('latitude and longitude', $this);
        }

        return array_filter(
            ['latitude' => $this->latitude, 'longitude' => $this->longitude, 'name' => $this->name, 'address' => $this->address],
            static fn (float|string|null $value): bool => $value !== null,
        );
    }
}

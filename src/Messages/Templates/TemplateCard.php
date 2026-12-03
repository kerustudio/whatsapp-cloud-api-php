<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Templates;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Media\Media;

/**
 * The values for one card of a carousel template: its image or video, its body variables
 * and its buttons. Send exactly as many cards as the template was created with.
 */
final class TemplateCard
{
    /** @var list<array<string, mixed>> */
    private array $body = [];

    /** @var list<TemplateButton> */
    private array $buttons = [];

    private function __construct(private readonly Parameter $header) {}

    public static function image(Media|string $image): self
    {
        return new self(Parameter::image($image));
    }

    public static function video(Media|string $video): self
    {
        return new self(Parameter::video($video));
    }

    /**
     * @param  array<array-key, Parameter|string|int|float>  $values
     */
    public function body(array $values): self
    {
        $card = clone $this;
        $card->body = Parameters::body($values);

        return $card;
    }

    public function button(TemplateButton $button): self
    {
        if (count($this->buttons) === 2) {
            throw InvalidMessage::invalid('carousel template card', 'can have at most 2 buttons');
        }

        $card = clone $this;
        $card->buttons[] = $button;

        return $card;
    }

    /**
     * @return array{card_index: int, components: list<array<string, mixed>>}
     */
    public function toArray(int $index): array
    {
        $components = [['type' => 'header', 'parameters' => [$this->header->toArray()]]];

        if ($this->body !== []) {
            $components[] = ['type' => 'body', 'parameters' => $this->body];
        }

        foreach ($this->buttons as $button) {
            $components[] = $button->toArray();
        }

        return ['card_index' => $index, 'components' => $components];
    }
}

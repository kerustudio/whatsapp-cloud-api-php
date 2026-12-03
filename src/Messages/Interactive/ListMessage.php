<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\Concerns\HasFooter;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * A button that opens a list of rows in up to 10 sections. A list holds at most 10 rows in
 * all its sections together, and the chosen row's ID comes back in a `list_reply` webhook.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/messages/interactive-list-messages
 */
final class ListMessage extends InteractiveMessage
{
    use HasFooter;

    public const MAX_SECTIONS = 10;

    public const MAX_ROWS = 10;

    private ?string $buttonLabel = null;

    /** @var list<ListSection> */
    private array $sections = [];

    /**
     * Lists take a text header only.
     */
    public function header(string $text): self
    {
        $message = clone $this;
        $message->header = Header::text($text);

        return $message;
    }

    /**
     * The label of the button that opens the list.
     */
    public function buttonLabel(string $label): self
    {
        $message = clone $this;
        $message->buttonLabel = Assert::text($label, 20, 'list button label');

        return $message;
    }

    public function section(string $title, ListRow ...$rows): self
    {
        $sections = [...$this->sections, new ListSection($title, ...$rows)];

        Assert::count($sections, 1, self::MAX_SECTIONS, 'list sections');
        Assert::count($this->rowsIn($sections), 1, self::MAX_ROWS, 'rows in a list');
        Assert::unique(array_map(static fn (ListRow $row): string => $row->id, $this->rowsIn($sections)), 'row ID');

        $message = clone $this;
        $message->sections = $sections;

        return $message;
    }

    protected function interactiveType(): string
    {
        return 'list';
    }

    protected function maxBodyLength(): int
    {
        return 4096;
    }

    protected function action(): array
    {
        if ($this->buttonLabel === null) {
            throw InvalidMessage::missing('button label', $this);
        }

        if ($this->sections === []) {
            throw InvalidMessage::missing('section', $this);
        }

        return [
            'button' => $this->buttonLabel,
            'sections' => array_map(static fn (ListSection $section): array => $section->toArray(), $this->sections),
        ];
    }

    /**
     * @param  list<ListSection>  $sections
     * @return list<ListRow>
     */
    private function rowsIn(array $sections): array
    {
        return array_merge(...array_map(static fn (ListSection $section): array => $section->rows, $sections));
    }
}

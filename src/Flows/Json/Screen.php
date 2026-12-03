<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json;

use JsonSerializable;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Component;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\EmbeddedLink;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Footer;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Image;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\OptIn;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * One page of a flow:
 *
 *     Screen::make('BOOKING')
 *         ->title('Book a massage')
 *         ->data('services', [['id' => 'swedish', 'title' => 'Swedish']])
 *         ->add(
 *             Dropdown::make('service', 'Service', Expression::data('services')),
 *             Footer::make('Book', Action::complete(['service' => Expression::form('service')])),
 *         )
 *         ->terminal();
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/flows/guides/flowjson#screens
 */
final readonly class Screen implements JsonSerializable
{
    public const MAX_COMPONENTS = 50;

    /**
     * How many of each component one screen shows at most.
     */
    public const MAX_PER_SCREEN = [Footer::TYPE => 1, EmbeddedLink::TYPE => 2, OptIn::TYPE => 5, Image::TYPE => 3];

    /**
     * @param  array<string, array<string, mixed>>  $data  field schemas
     * @param  list<string>  $sensitive
     * @param  list<Component>  $components
     */
    private function __construct(
        public string $id,
        private string|Expression|null $title = null,
        private bool $terminal = false,
        private bool $success = true,
        private bool $refreshOnBack = false,
        private array $data = [],
        private array $sensitive = [],
        private array $components = [],
    ) {}

    /**
     * @param  string  $id  letters and underscores, such as `BOOKING`; `SUCCESS` is reserved
     */
    public static function make(string $id): self
    {
        if (preg_match('/^[A-Za-z_]+$/', $id) !== 1 || $id === 'SUCCESS') {
            throw InvalidRequest::invalid("screen ID [{$id}]", 'must be letters and underscores, other than SUCCESS');
        }

        return new self($id);
    }

    /**
     * Shown in the top bar.
     */
    public function title(string|Expression $title): self
    {
        return $this->with(title: Value::filled($title, 'screen title'));
    }

    /**
     * Adds components below those already added.
     */
    public function add(Component ...$components): self
    {
        return $this->with(components: [...$this->components, ...array_values($components)]);
    }

    /**
     * Makes the flow end here. Pass `success: false` when ending here is not a good
     * outcome, such as a booking that couldn't be made. A terminal screen needs a footer.
     */
    public function terminal(bool $success = true): self
    {
        return $this->with(terminal: true, success: $success);
    }

    /**
     * Asks the endpoint for fresh data when the user comes back to the previous screen.
     */
    public function refreshOnBack(bool $refresh = true): self
    {
        return $this->with(refreshOnBack: $refresh);
    }

    /**
     * Declares data the screen receives, typed from an example: `->data('name', 'Ana')`.
     * Arrays and objects are typed from their contents.
     */
    public function data(string $field, mixed $example): self
    {
        return $this->dataSchema($field, DataSchema::fromExample($field, $example));
    }

    /**
     * Declares data the screen receives with a JSON schema of your own, `__example__` included.
     *
     * @param  array<string, mixed>  $schema
     */
    public function dataSchema(string $field, array $schema): self
    {
        return $this->with(data: [...$this->data, Guard::filled($field, 'data field') => $schema]);
    }

    /**
     * Inputs whose values are masked in the summary the user sees after finishing.
     */
    public function sensitive(string ...$fields): self
    {
        return $this->with(sensitive: array_values(array_unique([...$this->sensitive, ...$fields])));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $components = Value::renderAll($this->components);
        $this->assertFits($components);

        return array_filter([
            'id' => $this->id,
            'title' => $this->title instanceof Expression ? (string) $this->title : $this->title,
            'terminal' => $this->terminal ? true : null,
            'success' => $this->terminal && ! $this->success ? false : null,
            'refresh_on_back' => $this->refreshOnBack ? true : null,
            'data' => $this->data === [] ? null : $this->data,
            'sensitive' => $this->sensitive === [] ? null : $this->sensitive,
            'layout' => ['type' => 'SingleColumnLayout', 'children' => $components],
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * @param  array<array-key, mixed>  $components
     */
    private function assertFits(array $components): void
    {
        if ($components === []) {
            throw InvalidRequest::invalid("screen [{$this->id}]", 'needs at least one component');
        }

        $counts = ComponentTree::visibleCounts($components);

        if (array_sum($counts) > self::MAX_COMPONENTS) {
            throw InvalidRequest::invalid("screen [{$this->id}]", 'can show at most '.self::MAX_COMPONENTS.' components');
        }

        foreach (self::MAX_PER_SCREEN as $type => $max) {
            if (($counts[$type] ?? 0) > $max) {
                throw InvalidRequest::invalid("screen [{$this->id}]", "can show at most {$max} {$type}");
            }
        }

        if ($this->terminal && ! isset($counts[Footer::TYPE])) {
            throw InvalidRequest::invalid("screen [{$this->id}]", 'is terminal, so it needs a footer');
        }

        $names = ComponentTree::strings(ComponentTree::flatten($components), 'name');
        $duplicates = array_unique(array_diff_assoc($names, array_unique($names)));

        if ($duplicates !== []) {
            throw InvalidRequest::invalid("screen [{$this->id}]", 'has inputs sharing the name '.implode(', ', $duplicates));
        }
    }

    /**
     * A copy with the given values changed.
     *
     * @param  array<string, array<string, mixed>>|null  $data
     * @param  list<string>|null  $sensitive
     * @param  list<Component>|null  $components
     */
    private function with(
        string|Expression|null $title = null,
        ?bool $terminal = null,
        ?bool $success = null,
        ?bool $refreshOnBack = null,
        ?array $data = null,
        ?array $sensitive = null,
        ?array $components = null,
    ): self {
        return new self(
            $this->id,
            $title ?? $this->title,
            $terminal ?? $this->terminal,
            $success ?? $this->success,
            $refreshOnBack ?? $this->refreshOnBack,
            $data ?? $this->data,
            $sensitive ?? $this->sensitive,
            $components ?? $this->components,
        );
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json;

use JsonSerializable;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Footer;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\RichText;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\TextInput;

/**
 * A flow's Flow JSON, ready for `$whatsapp->flows()->create(...)` or `updateJson(...)`:
 *
 *     FlowDefinition::make($welcome, $booking)                  // screens navigate by actions
 *
 *     FlowDefinition::make($pickTime, $confirm)
 *         ->withEndpoint()                                       // or with your flow endpoint
 *         ->route('PICK_TIME', 'CONFIRM')
 *         ->route('CONFIRM');
 *
 * It checks what Meta's docs state before Meta does: screen limits, navigation targets,
 * routing and features newer than the chosen version.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/flows/guides/flowjson
 */
final readonly class FlowDefinition implements JsonSerializable
{
    public const MAX_BRANCHES = 10;

    /**
     * @param  list<Screen>  $screens
     * @param  array<string, list<string>>  $routes
     */
    private function __construct(
        private array $screens,
        private FlowVersion $version,
        private ?DataApiVersion $dataApiVersion = null,
        private array $routes = [],
    ) {}

    /**
     * The screens in order; the first one the user sees is the one nothing navigates to.
     */
    public static function make(Screen ...$screens): self
    {
        return new self(array_values($screens), FlowVersion::latest());
    }

    public function add(Screen ...$screens): self
    {
        return $this->with(screens: [...$this->screens, ...array_values($screens)]);
    }

    /**
     * Meta's recommended version is the default.
     */
    public function version(FlowVersion $version): self
    {
        return $this->with(version: $version);
    }

    /**
     * Powers the flow with your data endpoint, which then needs a route for each screen.
     */
    public function withEndpoint(DataApiVersion $version = DataApiVersion::V4_0): self
    {
        return $this->with(dataApiVersion: $version);
    }

    /**
     * The screens your endpoint may open next from a screen; none for a last screen. Only
     * list forward moves: going back is allowed along every route.
     */
    public function route(string $from, string ...$to): self
    {
        return $this->with(routes: [...$this->routes, $from => array_values(array_unique($to))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $screens = $this->renderScreens();

        foreach ($screens as $id => $screen) {
            $components = ComponentTree::flatten($this->children($screen));
            $this->assertActionsFit($id, $components, array_keys($screens));
            $this->assertVersionFits($id, $components);
        }

        $this->assertRoutesFit(array_keys($screens));

        return array_filter([
            'version' => $this->version->value,
            'data_api_version' => $this->dataApiVersion?->value,
            'routing_model' => $this->routes === [] ? null : (object) $this->routes,
            'screens' => array_values($screens),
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
     * @return array<string, array<string, mixed>>
     */
    private function renderScreens(): array
    {
        if ($this->screens === []) {
            throw InvalidRequest::invalid('flow', 'needs at least one screen');
        }

        $screens = [];

        foreach ($this->screens as $screen) {
            if (isset($screens[$screen->id])) {
                throw InvalidRequest::invalid("screen ID [{$screen->id}]", 'is used twice');
            }

            $screens[$screen->id] = $screen->toArray();
        }

        if (array_filter($screens, static fn (array $screen): bool => isset($screen['terminal'])) === []) {
            throw InvalidRequest::invalid('flow', 'needs a terminal screen to end on');
        }

        return $screens;
    }

    /**
     * Navigation must lead to another existing screen, and endpoint actions need an endpoint.
     *
     * @param  list<array<array-key, mixed>>  $components
     * @param  list<string>  $screenIds
     */
    private function assertActionsFit(string $screenId, array $components, array $screenIds): void
    {
        $targets = [];

        foreach ($components as $component) {
            foreach ($component as $property => $action) {
                if (! is_string($property) || ! str_ends_with($property, '-action') || ! is_array($action)) {
                    continue;
                }

                if (($action['name'] ?? null) === Action::DATA_EXCHANGE && ! $this->dataApiVersion instanceof DataApiVersion) {
                    throw InvalidRequest::invalid("screen [{$screenId}]", 'uses data_exchange, which needs withEndpoint()');
                }

                $next = is_array($action['next'] ?? null) ? $action['next']['name'] ?? null : null;

                if (is_string($next)) {
                    $this->assertLeadsElsewhere("screen [{$screenId}]", $screenId, $next, $screenIds);
                    $targets[$next] = true;
                }
            }
        }

        if (count($targets) > self::MAX_BRANCHES) {
            throw InvalidRequest::invalid("screen [{$screenId}]", 'can lead to at most '.self::MAX_BRANCHES.' screens');
        }
    }

    /**
     * @param  list<array<array-key, mixed>>  $components
     */
    private function assertVersionFits(string $screenId, array $components): void
    {
        $types = ComponentTree::strings($components, 'type');

        if (in_array(RichText::TYPE, $types, true)) {
            $allowed = $this->version->isAtLeast(FlowVersion::V6_3) ? [RichText::TYPE, Footer::TYPE] : [RichText::TYPE];

            if (array_diff($types, $allowed) !== []) {
                throw InvalidRequest::invalid("screen [{$screenId}]", 'with RichText can only also hold '.implode(' and ', $allowed)." in Flow JSON {$this->version->value}");
            }
        }

        foreach ($components as $component) {
            if (($component['type'] ?? null) === TextInput::TYPE && isset($component['pattern']) && ! $this->version->isAtLeast(FlowVersion::V6_2)) {
                throw InvalidRequest::invalid("screen [{$screenId}]", 'uses input patterns, which need Flow JSON 6.2 or later');
            }
        }
    }

    /**
     * @param  list<string>  $screenIds
     */
    private function assertRoutesFit(array $screenIds): void
    {
        if (! $this->dataApiVersion instanceof DataApiVersion) {
            if ($this->routes !== []) {
                throw InvalidRequest::invalid('routes', 'are for flows with an endpoint; navigate actions route the others');
            }

            return;
        }

        if ($this->routes === []) {
            throw InvalidRequest::invalid('flow', 'with an endpoint needs routes, one per screen');
        }

        foreach ($this->routes as $from => $targets) {
            if (! in_array($from, $screenIds, true)) {
                throw InvalidRequest::invalid('routes', "start from unknown screen [{$from}]");
            }

            if (count($targets) > self::MAX_BRANCHES) {
                throw InvalidRequest::invalid("route from [{$from}]", 'can lead to at most '.self::MAX_BRANCHES.' screens');
            }

            foreach ($targets as $target) {
                $this->assertLeadsElsewhere("route from [{$from}]", $from, $target, $screenIds);
            }
        }
    }

    /**
     * A move must lead to another screen of the flow.
     *
     * @param  list<string>  $screenIds
     */
    private function assertLeadsElsewhere(string $context, string $from, string $target, array $screenIds): void
    {
        if (! in_array($target, $screenIds, true)) {
            throw InvalidRequest::invalid($context, "leads to unknown screen [{$target}]");
        }

        if ($target === $from) {
            throw InvalidRequest::invalid($context, 'cannot lead to itself');
        }
    }

    /**
     * @param  array<string, mixed>  $screen
     * @return array<array-key, mixed>
     */
    private function children(array $screen): array
    {
        $layout = is_array($screen['layout'] ?? null) ? $screen['layout'] : [];

        return is_array($layout['children'] ?? null) ? $layout['children'] : [];
    }

    /**
     * A copy with the given values changed.
     *
     * @param  list<Screen>|null  $screens
     * @param  array<string, list<string>>|null  $routes
     */
    private function with(
        ?array $screens = null,
        ?FlowVersion $version = null,
        ?DataApiVersion $dataApiVersion = null,
        ?array $routes = null,
    ): self {
        return new self(
            $screens ?? $this->screens,
            $version ?? $this->version,
            $dataApiVersion ?? $this->dataApiVersion,
            $routes ?? $this->routes,
        );
    }
}

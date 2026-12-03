<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Routing;

use Closure;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\IncomingMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Notification;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * Sends each update to the first route whose filter matches it, in the order the routes
 * were added. Incoming messages no route matches go to the fallback. Handlers receive the
 * update and the filter's captured values; their exceptions are not caught.
 *
 *     $router = Router::make()
 *         ->on(Filter::text('menu')->direct(), fn (TextMessage $message) => …)
 *         ->on(Filter::matches('/^order\s+(?<number>A\d+)$/i'), fn (TextMessage $message, array $captures) => …)
 *         ->on(Filter::of(TemplateStatusUpdate::class), fn (TemplateStatusUpdate $update) => …)
 *         ->fallback(fn (IncomingMessage $message) => …);
 *
 *     $router->dispatch(Webhook::verifyAndParse($body, $signature, $appSecret));
 */
final readonly class Router
{
    /**
     * @param  list<Route>  $routes
     * @param  (Closure(IncomingMessage, array<string, string>): mixed)|null  $fallback
     */
    private function __construct(
        private array $routes = [],
        private ?Closure $fallback = null,
    ) {}

    public static function make(): self
    {
        return new self;
    }

    /**
     * Adds a route, tried after those already added.
     *
     * @param  callable(Update, array<string, string>): mixed  $handler  typed with the update class it expects
     */
    public function on(Filter $filter, callable $handler): self
    {
        return new self([...$this->routes, new Route($filter, $handler(...))], $this->fallback);
    }

    /**
     * Handles incoming messages that no route matched, such as with a help message.
     *
     * @param  callable(IncomingMessage, array<string, string>): mixed  $handler
     */
    public function fallback(callable $handler): self
    {
        return new self($this->routes, $handler(...));
    }

    /**
     * Handles every update in the notification and returns how many were handled.
     */
    public function dispatch(Notification $notification): int
    {
        $handled = 0;

        foreach ($notification->updates() as $update) {
            if ($this->handle($update)) {
                $handled++;
            }
        }

        return $handled;
    }

    /**
     * Handles one update and says whether a route or the fallback took it.
     */
    public function handle(Update $update): bool
    {
        foreach ($this->routes as $route) {
            $captures = $route->filter->match($update);

            if ($captures !== null) {
                ($route->handler)($update, $captures);

                return true;
            }
        }

        if ($this->fallback instanceof Closure && $update instanceof IncomingMessage) {
            ($this->fallback)($update, []);

            return true;
        }

        return false;
    }
}

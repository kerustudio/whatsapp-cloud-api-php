<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Routing;

use Closure;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Webhooks\Calls\CallEvent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\AudioMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\ButtonMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\ButtonReply;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\DocumentMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\FlowReply;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\ImageMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\IncomingMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\ListReply;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\LocationMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\OrderMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\ReactionMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\StickerMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\TextMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\VideoMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Statuses\MessageStatus;
use KeruStudio\WhatsAppCloudApi\Webhooks\Statuses\PaymentUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Statuses\Status;
use KeruStudio\WhatsAppCloudApi\Webhooks\Templates\TemplateStatusUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * Decides whether a route handles an update. Filters are immutable and combine fluently:
 *
 *     Filter::text('menu')->direct()
 *     Filter::matches('/^order\s+(?<number>A\d+)$/i')->from($rider)
 *     Filter::button('confirm_*')->or(Filter::text('yes'))
 *
 * A match may capture values, such as a pattern's named groups, which reach the handler.
 */
final readonly class Filter
{
    /**
     * @param  Closure(Update): (array<string, string>|null)  $test  the captured values when it matches, null when not
     */
    private function __construct(private Closure $test) {}

    /**
     * Every update.
     */
    public static function everything(): self
    {
        return new self(static fn (Update $update): array => []);
    }

    /**
     * Updates of the given classes: message types, group events or account events such as
     * {@see TemplateStatusUpdate}.
     *
     * @param  class-string<Update>  ...$classes
     */
    public static function of(string ...$classes): self
    {
        if ($classes === []) {
            throw InvalidRequest::invalid('filter', 'needs at least one class');
        }

        return self::when(static function (Update $update) use ($classes): bool {
            foreach ($classes as $class) {
                if ($update instanceof $class) {
                    return true;
                }
            }

            return false;
        });
    }

    /**
     * Any incoming message.
     */
    public static function message(): self
    {
        return self::of(IncomingMessage::class);
    }

    /**
     * Text messages equal to one of the texts, ignoring case and surrounding spaces.
     */
    public static function text(string ...$texts): self
    {
        $wanted = array_map(self::normalise(...), $texts);

        return self::onText(static fn (string $body): bool => in_array(self::normalise($body), $wanted, true));
    }

    /**
     * Text messages starting with the prefix, ignoring case and leading spaces.
     */
    public static function startsWith(string $prefix): self
    {
        $prefix = self::normalise($prefix);

        return self::onText(static fn (string $body): bool => str_starts_with(self::normalise($body), $prefix));
    }

    /**
     * Text messages matching the regular expression. Its named groups are captured:
     * `/^order\s+(?<number>A\d+)$/i` passes `number` to the handler.
     */
    public static function matches(string $pattern): self
    {
        self::assertValidPattern($pattern);

        return new self(static function (Update $update) use ($pattern): ?array {
            if (! $update instanceof TextMessage || preg_match($pattern, $update->body, $groups) !== 1) {
                return null;
            }

            return array_filter($groups, is_string(...), ARRAY_FILTER_USE_KEY);
        });
    }

    /**
     * Taps on reply buttons or template quick replies whose ID or payload fits the pattern,
     * where `*` stands for anything: `confirm_*`.
     */
    public static function button(string $pattern): self
    {
        return self::when(static fn (Update $update): bool => match (true) {
            $update instanceof ButtonReply => self::fits($pattern, $update->buttonId),
            $update instanceof ButtonMessage => $update->payload !== null && self::fits($pattern, $update->payload),
            default => false,
        });
    }

    /**
     * List picks whose row ID fits the pattern, where `*` stands for anything.
     */
    public static function listReply(string $pattern): self
    {
        return self::when(static fn (Update $update): bool => $update instanceof ListReply && self::fits($pattern, $update->rowId));
    }

    /**
     * Completed flows whose flow token fits the pattern, where `*` stands for anything:
     * send flows with tokens such as `food_order:A101` and route them with `food_order:*`.
     */
    public static function flow(string $tokenPattern = '*'): self
    {
        return self::when(static function (Update $update) use ($tokenPattern): bool {
            if (! $update instanceof FlowReply || ! $update->isFlow()) {
                return false;
            }

            $token = $update->flowToken();

            return $tokenPattern === '*' || ($token !== null && self::fits($tokenPattern, $token));
        });
    }

    /**
     * Images, videos, audio, documents and stickers.
     */
    public static function media(): self
    {
        return self::of(ImageMessage::class, VideoMessage::class, AudioMessage::class, DocumentMessage::class, StickerMessage::class);
    }

    /**
     * Carts users send from your catalog.
     */
    public static function order(): self
    {
        return self::of(OrderMessage::class);
    }

    public static function location(): self
    {
        return self::of(LocationMessage::class);
    }

    /**
     * Reactions, optionally only with one of the emojis. Removed reactions have no emoji.
     */
    public static function reaction(string ...$emojis): self
    {
        return self::when(static fn (Update $update): bool => $update instanceof ReactionMessage
            && ($emojis === [] || in_array($update->emoji, $emojis, true)));
    }

    /**
     * Statuses of sent messages, optionally only the given ones.
     */
    public static function status(MessageStatus ...$statuses): self
    {
        return self::when(static fn (Update $update): bool => $update instanceof Status
            && ($statuses === [] || in_array($update->status(), $statuses, true)));
    }

    /**
     * Call events, or only those of the classes, such as `CallConnected::class`.
     *
     * @param  class-string<CallEvent>  ...$events
     */
    public static function call(string ...$events): self
    {
        return self::of(...($events === [] ? [CallEvent::class] : $events));
    }

    /**
     * Payment updates, optionally only for the given order reference IDs.
     */
    public static function payment(string ...$referenceIds): self
    {
        return self::when(static fn (Update $update): bool => $update instanceof PaymentUpdate
            && ($referenceIds === [] || in_array($update->payment->referenceId, $referenceIds, true)));
    }

    /**
     * Updates the callback accepts.
     *
     * @param  Closure(Update): bool  $test
     */
    public static function when(Closure $test): self
    {
        return new self(static fn (Update $update): ?array => $test($update) ? [] : null);
    }

    /**
     * Updates every filter matches, with all their captures.
     */
    public static function all(self ...$filters): self
    {
        return new self(static function (Update $update) use ($filters): ?array {
            $captures = [];

            foreach ($filters as $filter) {
                $matched = $filter->match($update);

                if ($matched === null) {
                    return null;
                }

                $captures = [...$captures, ...$matched];
            }

            return $captures;
        });
    }

    /**
     * Updates any of the filters matches, with the captures of the first that does.
     */
    public static function oneOf(self ...$filters): self
    {
        return new self(static function (Update $update) use ($filters): ?array {
            foreach ($filters as $filter) {
                $matched = $filter->match($update);

                if ($matched !== null) {
                    return $matched;
                }
            }

            return null;
        });
    }

    /**
     * Updates the filter doesn't match.
     */
    public static function not(self $filter): self
    {
        return new self(static fn (Update $update): ?array => $filter->match($update) === null ? [] : null);
    }

    public function and(self $filter): self
    {
        return self::all($this, $filter);
    }

    public function or(self $filter): self
    {
        return self::oneOf($this, $filter);
    }

    /**
     * Only messages sent to the business in a one-to-one chat.
     */
    public function direct(): self
    {
        return $this->and(self::when(static fn (Update $update): bool => $update instanceof IncomingMessage && ! $update->isInGroup()));
    }

    /**
     * Only messages and statuses in a group: the given one, or any.
     */
    public function inGroup(Group|string|null $group = null): self
    {
        $wanted = $group === null ? null : (string) ($group instanceof Group ? $group : Group::id($group));

        return $this->and(self::when(static function (Update $update) use ($wanted): bool {
            $updateGroup = match (true) {
                $update instanceof IncomingMessage => $update->group,
                $update instanceof Status => $update->group,
                default => null,
            };

            return $updateGroup instanceof Group && ($wanted === null || (string) $updateGroup === $wanted);
        }));
    }

    /**
     * Only messages from one of the users, matched by phone number or BSUID.
     */
    public function from(User ...$users): self
    {
        return $this->and(self::when(static function (Update $update) use ($users): bool {
            if (! $update instanceof IncomingMessage || ! $update->from instanceof User) {
                return false;
            }

            foreach ($users as $user) {
                if ($update->from->is($user)) {
                    return true;
                }
            }

            return false;
        }));
    }

    /**
     * The captured values when the update matches, null when it doesn't.
     *
     * @return array<string, string>|null
     */
    public function match(Update $update): ?array
    {
        return ($this->test)($update);
    }

    /**
     * @param  Closure(string): bool  $test
     */
    private static function onText(Closure $test): self
    {
        return self::when(static fn (Update $update): bool => $update instanceof TextMessage && $test($update->body));
    }

    private static function assertValidPattern(string $pattern): void
    {
        set_error_handler(static fn (): bool => true);

        try {
            $valid = preg_match($pattern, '') !== false;
        } finally {
            restore_error_handler();
        }

        if (! $valid) {
            throw InvalidRequest::invalid("pattern [{$pattern}]", 'is not a valid regular expression');
        }
    }

    private static function normalise(string $text): string
    {
        return mb_strtolower(trim($text));
    }

    private static function fits(string $pattern, string $value): bool
    {
        $regex = '/^'.str_replace('\*', '.*', preg_quote($pattern, '/')).'$/s';

        return preg_match($regex, $value) === 1;
    }
}

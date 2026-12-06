<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Routing\Filter;
use KeruStudio\WhatsAppCloudApi\Routing\Router;
use KeruStudio\WhatsAppCloudApi\Webhooks\Account\AccountUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Groups\ParticipantsJoined;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\IncomingMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\TextMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Notification;
use KeruStudio\WhatsAppCloudApi\Webhooks\Statuses\MessageStatus;
use KeruStudio\WhatsAppCloudApi\Webhooks\Statuses\Status;
use KeruStudio\WhatsAppCloudApi\Webhooks\Templates\TemplateStatusUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;
use KeruStudio\WhatsAppCloudApi\Webhooks\Webhook;

/**
 * A notification holding one incoming message, as Meta would send it.
 *
 * @param  array<string, mixed>  $message  the message's own fields, such as `text`
 */
function incoming(array $message, string $from = '16505551234'): Notification
{
    return Webhook::parse((string) json_encode(['object' => 'whatsapp_business_account', 'entry' => [[
        'id' => '102290129340398',
        'changes' => [['field' => 'messages', 'value' => [
            'messaging_product' => 'whatsapp',
            'metadata' => ['display_phone_number' => '15550051310', 'phone_number_id' => '106540352242922'],
            'messages' => [['from' => $from, 'id' => 'wamid.'.bin2hex(random_bytes(4)), 'timestamp' => '1700000000', ...$message]],
        ]]],
    ]]]));
}

function text(string $body, ?string $group = null, string $from = '16505551234'): Update
{
    $message = ['type' => 'text', 'text' => ['body' => $body]];

    if ($group !== null) {
        $message['group_id'] = $group;
    }

    return incoming($message, $from)->updates()[0];
}

it('lists every update in the order Meta sent it', function (): void {
    expect(array_map(get_class(...), parsedWebhook('status-read-group-from-template')->updates()))->toBe([Status::class])
        ->and(parsedWebhook('group-participants-joined-from-template')->updates()[0])->toBeInstanceOf(ParticipantsJoined::class)
        ->and(parsedWebhook('message-template-status-update')->updates()[0])->toBeInstanceOf(TemplateStatusUpdate::class)
        ->and(parsedWebhook('account-update')->updates()[0])->toBeInstanceOf(AccountUpdate::class);
});

it('sends an update to the first route that matches, with its captures', function (): void {
    $handled = [];

    $router = Router::make()
        ->on(Filter::text('menu'), function (TextMessage $message) use (&$handled): void {
            $handled[] = "menu: {$message->body}";
        })
        ->on(Filter::matches('/^order\s+(?<number>A\d+)$/i'), function (TextMessage $message, array $captures) use (&$handled): void {
            $handled[] = "order {$captures['number']}";
        })
        ->on(Filter::message(), function () use (&$handled): void {
            $handled[] = 'any message';
        });

    expect($router->handle(text('  MENU ')))->toBeTrue()
        ->and($router->handle(text('order A101')))->toBeTrue()
        ->and($router->handle(text('hello')))->toBeTrue()
        ->and($handled)->toBe(['menu:   MENU ', 'order A101', 'any message']);
});

it('falls back for messages only, and reports what it handled', function (): void {
    $fallbacks = 0;

    $router = Router::make()
        ->on(Filter::text('menu'), fn (): null => null)
        ->fallback(function (IncomingMessage $message) use (&$fallbacks): void {
            $fallbacks++;
        });

    expect($router->dispatch(incoming(['type' => 'text', 'text' => ['body' => 'what?']])))->toBe(1)
        ->and($router->dispatch(parsedWebhook('status-read-group-from-template')))->toBe(0)
        ->and($fallbacks)->toBe(1);
});

it('leaves routers unchanged when adding routes', function (): void {
    $empty = Router::make();
    $withRoute = $empty->on(Filter::everything(), fn (): null => null);

    expect($empty->handle(text('hi')))->toBeFalse()
        ->and($withRoute->handle(text('hi')))->toBeTrue();
});

it('matches text by value, prefix and pattern', function (Filter $filter, string $body, bool $matches): void {
    expect($filter->match(text($body)) !== null)->toBe($matches);
})->with([
    'equal ignoring case' => [Filter::text('Menu', 'start'), 'START', true],
    'not equal' => [Filter::text('menu'), 'menus', false],
    'prefix' => [Filter::startsWith('order'), ' Order A101', true],
    'no prefix' => [Filter::startsWith('order'), 'my order', false],
    'pattern' => [Filter::matches('/\d{3}/'), 'room 101', true],
    'no pattern' => [Filter::matches('/\d{3}/'), 'room', false],
]);

it('captures only named groups', function (): void {
    expect(Filter::matches('/^(order)\s+(?<number>A\d+)$/')->match(text('order A101')))->toBe(['number' => 'A101']);
});

it('refuses invalid patterns', function (): void {
    expect(fn (): Filter => Filter::matches('/unclosed'))->toThrow(InvalidRequest::class, 'not a valid regular expression')
        ->and(fn (): Filter => Filter::of())->toThrow(InvalidRequest::class);
});

it('matches buttons, list picks and flows by pattern', function (): void {
    $reply = firstMessage('interactive-button-reply');
    $quickReply = firstMessage('button');
    $list = firstMessage('interactive-list-reply');
    $flow = firstMessage('interactive-nfm-reply-from-template');

    expect(Filter::button('cancel-*')->match($reply))->toBe([])
        ->and(Filter::button('confirm-*')->match($reply))->toBeNull()
        ->and(Filter::button('Unsubscribe')->match($quickReply))->toBe([])
        ->and(Filter::listReply('priority_*')->match($list))->toBe([])
        ->and(Filter::listReply('standard_*')->match($list))->toBeNull()
        ->and(Filter::flow()->match($flow))->toBe([])
        ->and(Filter::flow('booking-*')->match($flow))->toBe([])
        ->and(Filter::flow('order-*')->match($flow))->toBeNull()
        ->and(Filter::flow()->match($reply))->toBeNull();
});

it('matches media, locations, reactions and statuses', function (): void {
    $read = parsedWebhook('status-read-group-from-template')->updates()[0];

    expect(Filter::media()->match(firstMessage('image')))->toBe([])
        ->and(Filter::media()->match(firstMessage('sticker')))->toBe([])
        ->and(Filter::media()->match(text('hi')))->toBeNull()
        ->and(Filter::location()->match(firstMessage('location')))->toBe([])
        ->and(Filter::reaction()->match(firstMessage('reaction')))->toBe([])
        ->and(Filter::reaction('👍')->match(firstMessage('reaction')))->toBe([])
        ->and(Filter::reaction('❤️')->match(firstMessage('reaction')))->toBeNull()
        ->and(Filter::status()->match($read))->toBe([])
        ->and(Filter::status(MessageStatus::Read)->match($read))->toBe([])
        ->and(Filter::status(MessageStatus::Failed)->match($read))->toBeNull()
        ->and(Filter::of(TemplateStatusUpdate::class)->match(parsedWebhook('message-template-status-update')->updates()[0]))->toBe([]);
});

it('narrows by chat and sender', function (): void {
    $group = 'HBgLMTY1MDM4Nzk0MzkVAgASGBQzQTRBNjU5OUFFRTAzODEwMTQ0RgA';

    expect(Filter::text('hi')->direct()->match(text('hi')))->toBe([])
        ->and(Filter::text('hi')->direct()->match(text('hi', $group)))->toBeNull()
        ->and(Filter::text('hi')->inGroup()->match(text('hi', $group)))->toBe([])
        ->and(Filter::text('hi')->inGroup($group)->match(text('hi', $group)))->toBe([])
        ->and(Filter::text('hi')->inGroup(Group::id('other'))->match(text('hi', $group)))->toBeNull()
        ->and(Filter::text('hi')->inGroup()->match(text('hi')))->toBeNull()
        ->and(Filter::status()->inGroup()->match(parsedWebhook('status-read-group-from-template')->updates()[0]))->toBe([])
        ->and(Filter::message()->from(User::withPhone('+1 650 555 1234'))->match(text('hi')))->toBe([])
        ->and(Filter::message()->from(User::withPhone('15550000000'))->match(text('hi')))->toBeNull();
});

it('combines filters', function (): void {
    $yes = Filter::text('yes')->or(Filter::button('confirm_*'));
    $orderInGroup = Filter::all(Filter::matches('/(?<number>A\d+)/'), Filter::matches('/(?<rider>R\d+)/'));

    expect($yes->match(text('yes')))->toBe([])
        ->and($yes->match(text('no')))->toBeNull()
        ->and(Filter::not(Filter::text('stop'))->match(text('go')))->toBe([])
        ->and(Filter::not(Filter::text('stop'))->match(text('stop')))->toBeNull()
        ->and(Filter::text('a')->and(Filter::text('b'))->match(text('a')))->toBeNull()
        ->and($orderInGroup->match(text('A101 by R7')))->toBe(['number' => 'A101', 'rider' => 'R7'])
        ->and(Filter::oneOf(Filter::matches('/(?<n>\d)/'), Filter::everything())->match(text('7')))->toBe(['n' => '7'])
        ->and(Filter::when(fn (Update $update): bool => $update instanceof TextMessage && strlen($update->body) > 3)->match(text('long')))->toBe([]);
});

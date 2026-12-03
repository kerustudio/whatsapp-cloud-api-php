<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnsupportedInGroups;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\CarouselCard;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\ContactInfoRequest;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\CtaUrl;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\Flow;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\Header;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\ListMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\ListRow;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\LocationRequest;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\MediaCarousel;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\ReplyButtons;

/**
 * @return array<string, mixed>
 */
function interactiveOf(array $body): array
{
    return $body['interactive'];
}

it('builds Meta\'s reply buttons example', function (): void {
    $message = ReplyButtons::to('+16505551234')
        ->header(Header::image('2762702990552401'))
        ->body('Hi Pablo! Your gardening workshop is scheduled for 9am tomorrow. Use the buttons if you need to reschedule. Thank you!')
        ->footer('Lucky Shrub: Your gateway to succulents!™')
        ->button('change-button', 'Change')
        ->button('cancel-button', 'Cancel');

    expect($message->toArray())->toBe([
        'messaging_product' => 'whatsapp',
        'recipient_type' => 'individual',
        'to' => '16505551234',
        'type' => 'interactive',
        'interactive' => [
            'type' => 'button',
            'header' => ['type' => 'image', 'image' => ['id' => '2762702990552401']],
            'body' => ['text' => 'Hi Pablo! Your gardening workshop is scheduled for 9am tomorrow. Use the buttons if you need to reschedule. Thank you!'],
            'footer' => ['text' => 'Lucky Shrub: Your gateway to succulents!™'],
            'action' => ['buttons' => [
                ['type' => 'reply', 'reply' => ['id' => 'change-button', 'title' => 'Change']],
                ['type' => 'reply', 'reply' => ['id' => 'cancel-button', 'title' => 'Cancel']],
            ]],
        ],
    ]);
});

it('keeps numeric button IDs as strings', function (): void {
    $buttons = interactiveOf(ReplyButtons::to('16505551234')->body('Pick')->button('1', 'One')->toArray())['action']['buttons'];

    expect($buttons[0]['reply']['id'])->toBe('1');
});

it('enforces Meta\'s reply button rules', function (Closure $build, string $message): void {
    expect($build)->toThrow(InvalidMessage::class, $message);
})->with([
    'a fourth button' => [fn (): ReplyButtons => ReplyButtons::make()->button('a', 'A')->button('b', 'B')->button('c', 'C')->button('d', 'D'), 'between 1 and 3 reply buttons'],
    'duplicate ID' => [fn (): ReplyButtons => ReplyButtons::make()->button('a', 'A')->button('a', 'B'), 'button ID must be unique'],
    'duplicate title' => [fn (): ReplyButtons => ReplyButtons::make()->button('a', 'Same')->button('b', 'Same'), 'button title must be unique'],
    'long title' => [fn (): ReplyButtons => ReplyButtons::make()->button('a', str_repeat('x', 21)), 'at most 20'],
    'long ID' => [fn (): ReplyButtons => ReplyButtons::make()->button(str_repeat('x', 257), 'A'), 'at most 256'],
    'no buttons' => [fn (): array => ReplyButtons::to('16505551234')->body('Hi')->toArray(), 'between 1 and 3'],
    'no body' => [fn (): array => ReplyButtons::to('16505551234')->button('a', 'A')->toArray(), 'button message needs a body'],
    'long body' => [fn (): ReplyButtons => ReplyButtons::make()->body(str_repeat('x', 1025)), 'at most 1024'],
    'long footer' => [fn (): ReplyButtons => ReplyButtons::make()->footer(str_repeat('x', 61)), 'at most 60'],
    'long header' => [fn (): Header => Header::text(str_repeat('x', 61)), 'at most 60'],
]);

it('builds Meta\'s list example', function (): void {
    $message = ListMessage::to('16505551234')
        ->header('Choose Shipping Option')
        ->body('Which shipping option do you prefer?')
        ->footer('Lucky Shrub: Your gateway to succulents™')
        ->buttonLabel('Shipping Options')
        ->section('I want it ASAP!', new ListRow('priority_express', 'Priority Mail Express', 'Next Day to 2 Days'), new ListRow('priority_mail', 'Priority Mail', '1–3 Days'))
        ->section('I can wait a bit', new ListRow('usps_ground_advantage', 'USPS Ground Advantage', '2–5 Days'), new ListRow('media_mail', 'Media Mail'));

    expect(interactiveOf($message->toArray()))->toBe([
        'type' => 'list',
        'header' => ['type' => 'text', 'text' => 'Choose Shipping Option'],
        'body' => ['text' => 'Which shipping option do you prefer?'],
        'footer' => ['text' => 'Lucky Shrub: Your gateway to succulents™'],
        'action' => [
            'button' => 'Shipping Options',
            'sections' => [
                ['title' => 'I want it ASAP!', 'rows' => [
                    ['id' => 'priority_express', 'title' => 'Priority Mail Express', 'description' => 'Next Day to 2 Days'],
                    ['id' => 'priority_mail', 'title' => 'Priority Mail', 'description' => '1–3 Days'],
                ]],
                ['title' => 'I can wait a bit', 'rows' => [
                    ['id' => 'usps_ground_advantage', 'title' => 'USPS Ground Advantage', 'description' => '2–5 Days'],
                    ['id' => 'media_mail', 'title' => 'Media Mail'],
                ]],
            ],
        ],
    ]);
});

it('allows long list bodies', function (): void {
    expect(fn (): ListMessage => ListMessage::make()->body(str_repeat('x', 4096)))->not->toThrow(InvalidMessage::class);
});

it('enforces Meta\'s list rules', function (Closure $build, string $message): void {
    expect($build)->toThrow(InvalidMessage::class, $message);
})->with([
    'eleven rows across sections' => [fn (): ListMessage => ListMessage::make()
        ->section('A', ...array_map(fn (int $i): ListRow => new ListRow("a{$i}", "A{$i}"), range(1, 6)))
        ->section('B', ...array_map(fn (int $i): ListRow => new ListRow("b{$i}", "B{$i}"), range(1, 5))), 'between 1 and 10 rows in a list'],
    'duplicate row ID across sections' => [fn (): ListMessage => ListMessage::make()->section('A', new ListRow('same', 'One'))->section('B', new ListRow('same', 'Two')), 'row ID must be unique'],
    'empty section' => [fn (): ListMessage => ListMessage::make()->section('A'), 'rows in a section'],
    'long section title' => [fn (): ListMessage => ListMessage::make()->section(str_repeat('x', 25), new ListRow('a', 'A')), 'at most 24'],
    'long row title' => [fn (): ListRow => new ListRow('a', str_repeat('x', 25)), 'at most 24'],
    'long row description' => [fn (): ListRow => new ListRow('a', 'A', str_repeat('x', 73)), 'at most 72'],
    'long row ID' => [fn (): ListRow => new ListRow(str_repeat('x', 201), 'A'), 'at most 200'],
    'long button label' => [fn (): ListMessage => ListMessage::make()->buttonLabel(str_repeat('x', 21)), 'at most 20'],
    'no button label' => [fn (): array => ListMessage::to('16505551234')->body('Hi')->section('A', new ListRow('a', 'A'))->toArray(), 'list message needs a button label'],
    'no sections' => [fn (): array => ListMessage::to('16505551234')->body('Hi')->buttonLabel('Open')->toArray(), 'list message needs a section'],
]);

it('builds call-to-action URL messages', function (): void {
    $message = CtaUrl::to('16505551234')
        ->header(Header::image('https://www.luckyshrub.com/assets/lucky-shrub-banner-logo-v1.png'))
        ->body('Tap the button below to see available dates.')
        ->footer('Dates subject to change.')
        ->button('See Dates', 'https://www.luckyshrub.com?clickID=kqDGWd24Q5TRwoEQTICY7W1JKoXvaZOXWAS7h1P76s0R7Paec4');

    expect(interactiveOf($message->toArray()))->toBe([
        'type' => 'cta_url',
        'header' => ['type' => 'image', 'image' => ['link' => 'https://www.luckyshrub.com/assets/lucky-shrub-banner-logo-v1.png']],
        'body' => ['text' => 'Tap the button below to see available dates.'],
        'footer' => ['text' => 'Dates subject to change.'],
        'action' => ['name' => 'cta_url', 'parameters' => [
            'display_text' => 'See Dates',
            'url' => 'https://www.luckyshrub.com?clickID=kqDGWd24Q5TRwoEQTICY7W1JKoXvaZOXWAS7h1P76s0R7Paec4',
        ]],
    ]);
});

it('enforces Meta\'s call-to-action rules', function (Closure $build, string $message): void {
    expect($build)->toThrow(InvalidMessage::class, $message);
})->with([
    'header by media ID' => [fn (): CtaUrl => CtaUrl::make()->header(Header::video('123')), 'public media URL'],
    'not a URL' => [fn (): CtaUrl => CtaUrl::make()->button('Go', 'javascript:alert(1)'), 'not an http or https URL'],
    'no button' => [fn (): array => CtaUrl::to('16505551234')->body('Hi')->toArray(), 'cta_url message needs a button'],
]);

it('builds Meta\'s media carousel examples', function (): void {
    $card = fn (string $plant, string $name): CarouselCard => CarouselCard::image("https://www.luckyshrub.com/assets/{$plant}.jpeg")
        ->body("*{$name}*")
        ->quickReply("learn-{$plant}", 'Learn more')
        ->quickReply("fav-{$plant}", 'Add to favorites');

    $message = MediaCarousel::to('16505551234')
        ->body('Of course! Here are three of our latest arrivals, each under $25:')
        ->card($card('blue-echeveria', 'Blue Echeveria'))
        ->card($card('zebra-haworthia', 'Zebra Haworthia'));

    $interactive = interactiveOf($message->toArray());

    expect($interactive)->not->toHaveKeys(['header', 'footer'])
        ->and($interactive['type'])->toBe('carousel')
        ->and($interactive['action']['cards'][1])->toBe([
            'card_index' => 1,
            'type' => 'cta_url',
            'header' => ['type' => 'image', 'image' => ['link' => 'https://www.luckyshrub.com/assets/zebra-haworthia.jpeg']],
            'body' => ['text' => '*Zebra Haworthia*'],
            'action' => ['buttons' => [
                ['type' => 'quick_reply', 'quick_reply' => ['id' => 'learn-zebra-haworthia', 'title' => 'Learn more']],
                ['type' => 'quick_reply', 'quick_reply' => ['id' => 'fav-zebra-haworthia', 'title' => 'Add to favorites']],
            ]],
        ]);
});

it('builds carousel cards with URL buttons', function (): void {
    $card = CarouselCard::video('https://example.com/a.mp4')->urlButton('Buy now', 'https://shop.example.com/a');

    expect($card->toArray(0)['action'])->toBe(['name' => 'cta_url', 'parameters' => ['display_text' => 'Buy now', 'url' => 'https://shop.example.com/a']]);
});

it('enforces Meta\'s carousel rules', function (Closure $build, string $message): void {
    expect($build)->toThrow(InvalidMessage::class, $message);
})->with([
    'one card' => [fn (): array => MediaCarousel::to('16505551234')->body('Hi')->card(CarouselCard::image('https://e.com/a.jpg')->urlButton('Go', 'https://e.com'))->toArray(), 'between 2 and 10 carousel cards'],
    'eleven cards' => [fn (): MediaCarousel => array_reduce(range(1, 11), fn (MediaCarousel $carousel): MediaCarousel => $carousel->card(CarouselCard::image('https://e.com/a.jpg')->urlButton('Go', 'https://e.com')), MediaCarousel::make()), 'between 1 and 10'],
    'mixed button types' => [fn (): MediaCarousel => MediaCarousel::make()->card(CarouselCard::image('https://e.com/a.jpg')->urlButton('Go', 'https://e.com'))->card(CarouselCard::image('https://e.com/b.jpg')->quickReply('a', 'A')), 'same type and number'],
    'different quick reply counts' => [fn (): MediaCarousel => MediaCarousel::make()->card(CarouselCard::image('https://e.com/a.jpg')->quickReply('a', 'A'))->card(CarouselCard::image('https://e.com/b.jpg')->quickReply('b', 'B')->quickReply('c', 'C')), 'same type and number'],
    'card without buttons' => [fn (): MediaCarousel => MediaCarousel::make()->card(CarouselCard::image('https://e.com/a.jpg')), 'needs a URL button or quick-reply buttons'],
    'both button types' => [fn (): CarouselCard => CarouselCard::image('https://e.com/a.jpg')->urlButton('Go', 'https://e.com')->quickReply('a', 'A'), 'not both'],
    'header by media ID' => [fn (): CarouselCard => CarouselCard::image('123'), 'public media URL'],
    'long card body' => [fn (): CarouselCard => CarouselCard::image('https://e.com/a.jpg')->body(str_repeat('x', 161)), 'at most 160'],
    'three line breaks' => [fn (): CarouselCard => CarouselCard::image('https://e.com/a.jpg')->body("a\nb\nc\nd"), 'at most 2 line breaks'],
]);

it('builds location and contact info requests', function (): void {
    expect(interactiveOf(LocationRequest::to('16505551234')->body('Share your pickup location')->toArray()))->toBe([
        'type' => 'location_request_message',
        'body' => ['text' => 'Share your pickup location'],
        'action' => ['name' => 'send_location'],
    ])->and(ContactInfoRequest::to('US.13491208655302741918')->body('May we have your number?')->toArray())->toBe([
        'messaging_product' => 'whatsapp',
        'recipient_type' => 'individual',
        'recipient' => 'US.13491208655302741918',
        'type' => 'interactive',
        'interactive' => [
            'type' => 'request_contact_info',
            'body' => ['text' => 'May we have your number?'],
            'action' => ['name' => 'request_contact_info'],
        ],
    ]);
});

it('builds Meta\'s flow example', function (): void {
    $message = Flow::to('16505551234')
        ->header('Flow message header')
        ->body('Flow message body')
        ->footer('Flow message footer')
        ->flowId('123456')
        ->cta('Book!')
        ->token('AQAAAAACS5FpgQ_cAAAAAD0QI3s.')
        ->navigate('SCREEN_NAME', ['product_name' => 'name', 'product_price' => 100]);

    expect(interactiveOf($message->toArray()))->toBe([
        'type' => 'flow',
        'header' => ['type' => 'text', 'text' => 'Flow message header'],
        'body' => ['text' => 'Flow message body'],
        'footer' => ['text' => 'Flow message footer'],
        'action' => ['name' => 'flow', 'parameters' => [
            'flow_message_version' => '3',
            'flow_id' => '123456',
            'flow_cta' => 'Book!',
            'flow_token' => 'AQAAAAACS5FpgQ_cAAAAAD0QI3s.',
            'flow_action' => 'navigate',
            'flow_action_payload' => ['screen' => 'SCREEN_NAME', 'data' => ['product_name' => 'name', 'product_price' => 100]],
        ]],
    ]);
});

it('sends the fewest flow parameters Meta needs', function (): void {
    expect(interactiveOf(Flow::to('16505551234')->body('Book now')->flowName('appointment_booking_v1')->cta('Book!')->toArray())['action'])
        ->toBe(['name' => 'flow', 'parameters' => ['flow_message_version' => '3', 'flow_name' => 'appointment_booking_v1', 'flow_cta' => 'Book!']]);
});

it('opens flows by data exchange, and in draft mode', function (): void {
    $parameters = interactiveOf(Flow::to('16505551234')->body('Hi')->flowId('1')->cta('Open')->navigate('A', ['k' => 'v'])->dataExchange()->draft()->toArray())['action']['parameters'];

    expect($parameters)->toMatchArray(['mode' => 'draft', 'flow_action' => 'data_exchange'])
        ->and($parameters)->not->toHaveKey('flow_action_payload');
});

it('omits empty initial flow data', function (): void {
    expect(interactiveOf(Flow::to('16505551234')->body('Hi')->flowId('1')->cta('Open')->navigate('WELCOME')->toArray())['action']['parameters']['flow_action_payload'])
        ->toBe(['screen' => 'WELCOME']);
});

it('needs a flow and a button text', function (Closure $build, string $message): void {
    expect($build)->toThrow(InvalidMessage::class, $message);
})->with([
    'no flow' => [fn (): array => Flow::to('16505551234')->body('Hi')->cta('Open')->toArray(), 'flow ID or name'],
    'no button text' => [fn (): array => Flow::to('16505551234')->body('Hi')->flowId('1')->toArray(), 'button text'],
    'blank flow ID' => [fn (): Flow => Flow::make()->flowId(' '), 'flow ID is empty'],
]);

it('refuses interactive messages in groups', function (): void {
    [$client] = fakeGraph([]);

    expect(fn () => $client->messages()->send(ReplyButtons::to(Group::id('Y2FwaV9ncm91cDox'))->body('Hi')->button('a', 'A')))
        ->toThrow(UnsupportedInGroups::class, "don't accept button messages");
});

<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Messages\Template;
use KeruStudio\WhatsAppCloudApi\Messages\Templates\Parameter;
use KeruStudio\WhatsAppCloudApi\Messages\Templates\TemplateButton;
use KeruStudio\WhatsAppCloudApi\Messages\Templates\TemplateCard;

/**
 * @return array<string, mixed>
 */
function templateOf(Template $template): array
{
    return json_decode(json_encode($template->toArray(), JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR)['template'];
}

it('tells tests which template it sends', function (): void {
    $template = Template::to('16505551234')->name('order_shipped', 'en_US');

    expect($template->getName())->toBe('order_shipped')
        ->and($template->getLanguage())->toBe('en_US')
        ->and(Template::make()->getName())->toBeNull();
});

it('builds Meta\'s named parameters example', function (): void {
    $message = Template::to('+16505551234')
        ->name('order_confirmation', 'en_US')
        ->body(['first_name' => 'Jessica', 'order_number' => 'SKBUP2-4CPIG9']);

    expect($message->toArray())->toBe([
        'messaging_product' => 'whatsapp',
        'recipient_type' => 'individual',
        'to' => '16505551234',
        'type' => 'template',
        'template' => [
            'name' => 'order_confirmation',
            'language' => ['code' => 'en_US'],
            'components' => [[
                'type' => 'body',
                'parameters' => [
                    ['type' => 'text', 'parameter_name' => 'first_name', 'text' => 'Jessica'],
                    ['type' => 'text', 'parameter_name' => 'order_number', 'text' => 'SKBUP2-4CPIG9'],
                ],
            ]],
        ],
    ]);
});

it('builds Meta\'s positional parameters example', function (): void {
    expect(templateOf(Template::to('16505551234')->name('order_confirmation', 'en_US')->body(['Jessica', 'SKBUP2-4CPIG9']))['components'])->toBe([[
        'type' => 'body',
        'parameters' => [['type' => 'text', 'text' => 'Jessica'], ['type' => 'text', 'text' => 'SKBUP2-4CPIG9']],
    ]]);
});

it('sends templates without variables as just a name and language', function (): void {
    expect(templateOf(Template::to('US.13491208655302741918')->name('hello_world', 'en_US')))->toBe(['name' => 'hello_world', 'language' => ['code' => 'en_US']]);
});

it('takes currency, date and number values', function (): void {
    $parameters = templateOf(Template::to('16505551234')->name('receipt', 'en')->body([
        'total' => Parameter::currency('UGX', 25_000_000, 'UGX 25,000'),
        'paid_on' => Parameter::dateTime('4 December 2026'),
        'items' => 3,
    ]))['components'][0]['parameters'];

    expect($parameters)->toBe([
        ['type' => 'currency', 'parameter_name' => 'total', 'currency' => ['fallback_value' => 'UGX 25,000', 'code' => 'UGX', 'amount_1000' => 25000000]],
        ['type' => 'date_time', 'parameter_name' => 'paid_on', 'date_time' => ['fallback_value' => '4 December 2026']],
        ['type' => 'text', 'parameter_name' => 'items', 'text' => '3'],
    ]);
});

it('fills media and location headers', function (Parameter $header, array $expected): void {
    expect(templateOf(Template::to('16505551234')->name('update', 'en')->header($header))['components'][0])->toBe(['type' => 'header', 'parameters' => [$expected]]);
})->with([
    'image by ID' => [Parameter::image('2762702990552401'), ['type' => 'image', 'image' => ['id' => '2762702990552401']]],
    'document by URL' => [Parameter::document('https://example.com/invoice.pdf'), ['type' => 'document', 'document' => ['link' => 'https://example.com/invoice.pdf']]],
    'text variable' => [Parameter::text('Pablo'), ['type' => 'text', 'text' => 'Pablo']],
    'location' => [Parameter::location(37.44211676562361, -122.16155960083124, 'Philz Coffee', '101 Forest Ave, Palo Alto, CA 94301'), [
        'type' => 'location',
        'location' => ['latitude' => '37.44211676562361', 'longitude' => '-122.16155960083124', 'name' => 'Philz Coffee', 'address' => '101 Forest Ave, Palo Alto, CA 94301'],
    ]],
]);

it('writes coordinates without losing digits or using exponents', function (float $value, string $expected): void {
    expect(Parameter::location($value, 0)->toArray()['location']['latitude'])->toBe($expected);
})->with([
    'many digits' => [37.44211676562361, '37.44211676562361'],
    'whole number' => [12.0, '12'],
    'tiny value' => [0.0000001, '0.0000001'],
    'negative zero' => [-0.0, '0'],
    'no float noise' => [-12.148981, '-12.148981'],
    'shortest round trip' => [0.1 + 0.2, '0.30000000000000004'],
]);

it('refuses coordinates that are not numbers', function (): void {
    Parameter::location(NAN, 0);
})->throws(InvalidMessage::class, 'is not a latitude and longitude');

it('builds Meta\'s authentication template example', function (): void {
    expect(templateOf(Template::to('16505551234')->name('verification_code', 'en_US')->oneTimePassword('J$FpnYnP'))['components'])->toBe([
        ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => 'J$FpnYnP']]],
        ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [['type' => 'text', 'text' => 'J$FpnYnP']]],
    ]);
});

it('builds Meta\'s limited-time offer example', function (): void {
    $components = templateOf(Template::to('16505551234')
        ->name('limited_time_offer_caribbean_pkg_2023', 'en_US')
        ->header(Parameter::image('1602186516975000'))
        ->body(['Pablo', 'CARIBE25'])
        ->offerExpiresAt(new DateTimeImmutable('@1698562800'))
        ->button(TemplateButton::url(1, 'n3mtql'))
        ->button(TemplateButton::copyCode(0, 'CARIBE25')))['components'];

    expect(array_column($components, 'type'))->toBe(['header', 'body', 'limited_time_offer', 'button', 'button'])
        ->and($components[2]['parameters'])->toBe([['type' => 'limited_time_offer', 'limited_time_offer' => ['expiration_time_ms' => 1698562800000]]])
        ->and($components[3])->toBe(['type' => 'button', 'sub_type' => 'copy_code', 'index' => '0', 'parameters' => [['type' => 'coupon_code', 'coupon_code' => 'CARIBE25']]])
        ->and($components[4])->toBe(['type' => 'button', 'sub_type' => 'url', 'index' => '1', 'parameters' => [['type' => 'text', 'text' => 'n3mtql']]]);
});

it('percent-encodes URL button values as Meta requires', function (): void {
    expect(TemplateButton::url(0, 'Gonçalves', 'customer_name')->toArray()['parameters'])
        ->toBe([['type' => 'text', 'parameter_name' => 'customer_name', 'text' => 'Gon%C3%A7alves']])
        ->and(TemplateButton::url(0, 'New York')->toArray()['parameters'][0]['text'])->toBe('New%20York')
        ->and(TemplateButton::encodedUrl(0, 'already%20encoded')->toArray()['parameters'][0]['text'])->toBe('already%20encoded');
});

it('builds quick reply and flow buttons', function (): void {
    $components = templateOf(Template::to('16505551234')
        ->name('book_now', 'en')
        ->button(TemplateButton::flow(1, 'FLOW_TOKEN', ['service' => 'massage']))
        ->button(TemplateButton::quickReply(0, 'STOP_PROMOS'))
        ->button(TemplateButton::flow(2)))['components'];

    expect($components)->toBe([
        ['type' => 'button', 'sub_type' => 'quick_reply', 'index' => '0', 'parameters' => [['type' => 'payload', 'payload' => 'STOP_PROMOS']]],
        ['type' => 'button', 'sub_type' => 'flow', 'index' => '1', 'parameters' => [['type' => 'action', 'action' => ['flow_token' => 'FLOW_TOKEN', 'flow_action_data' => ['service' => 'massage']]]]],
        ['type' => 'button', 'sub_type' => 'flow', 'index' => '2', 'parameters' => [['type' => 'action', 'action' => []]]],
    ])->and(json_encode(TemplateButton::flow(0)->toArray(), JSON_THROW_ON_ERROR))->toContain('"action":{}');
});

it('builds Meta\'s media card carousel example', function (): void {
    $card = fn (string $image, string $payload): TemplateCard => TemplateCard::image($image)
        ->body(['10%', 'SUCCULENT10'])
        ->button(TemplateButton::quickReply(0, $payload))
        ->button(TemplateButton::url(1, 'last_chance'));

    $components = templateOf(Template::to('16505551234')
        ->name('carousel_template_media_cards_v1', 'en_US')
        ->body(['Pablo', '30%'])
        ->cards($card('1558081531584829', 'more-aloes'), $card('861236878885705', 'more-cacti')))['components'];

    expect($components[1]['type'])->toBe('carousel')
        ->and($components[1]['cards'][1])->toBe([
            'card_index' => 1,
            'components' => [
                ['type' => 'header', 'parameters' => [['type' => 'image', 'image' => ['id' => '861236878885705']]]],
                ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => '10%'], ['type' => 'text', 'text' => 'SUCCULENT10']]],
                ['type' => 'button', 'sub_type' => 'quick_reply', 'index' => '0', 'parameters' => [['type' => 'payload', 'payload' => 'more-cacti']]],
                ['type' => 'button', 'sub_type' => 'url', 'index' => '1', 'parameters' => [['type' => 'text', 'text' => 'last_chance']]],
            ],
        ]);
});

it('overrides the tap target', function (): void {
    expect(templateOf(Template::to('16505551234')->name('promo', 'en')->tapTarget('https://www.luckyshrub.com', 'Lucky Shrub'))['components'])->toBe([[
        'type' => 'tap_target_configuration',
        'parameters' => [['type' => 'tap_target_configuration', 'tap_target_configuration' => [['url' => 'https://www.luckyshrub.com', 'title' => 'Lucky Shrub']]]],
    ]]);
});

it('may be sent to groups', function (): void {
    [$client, $graph] = fakeGraph([graphJson(sentMessage())]);

    $client->messages()->send(Template::to(Group::id('Y2FwaV9ncm91cDox'))->name('team_update', 'en'));

    expect($graph->body())->toMatchArray(['recipient_type' => 'group', 'type' => 'template']);
});

it('refuses templates Meta would reject', function (Closure $build, string $message): void {
    expect($build)->toThrow(InvalidMessage::class, $message);
})->with([
    'no name' => [fn (): array => Template::to('16505551234')->toArray(), 'template message needs a name and language'],
    'uppercase name' => [fn (): Template => Template::make()->name('Order_Confirmation', 'en'), 'lowercase letters, digits and underscores'],
    'blank language' => [fn (): Template => Template::make()->name('a', ''), 'template language is empty'],
    'mixed named and positional' => [fn (): Template => Template::make()->body(['first_name' => 'A', 'B']), 'mixes named and positional'],
    'media in the body' => [fn (): Template => Template::make()->body([Parameter::image('1')]), "can't take a image parameter"],
    'currency header' => [fn (): Template => Template::make()->header(Parameter::currency('USD', 1000, '$1')), "can't take a currency parameter"],
    'naming media' => [fn (): Parameter => Parameter::image('1')->named('photo'), 'cannot be named'],
    'bad currency code' => [fn (): Parameter => Parameter::currency('usd', 1000, '$1'), 'ISO 4217'],
    'duplicate button index' => [fn (): Template => Template::make()->button(TemplateButton::quickReply(0, 'a'))->button(TemplateButton::quickReply(0, 'b')), 'template button index must be unique'],
    'button index out of range' => [fn (): TemplateButton => TemplateButton::quickReply(10, 'a'), 'between 0 and 9'],
    'long coupon code' => [fn (): TemplateButton => TemplateButton::copyCode(0, str_repeat('X', 21)), 'at most 20'],
    'long one-time password' => [fn (): TemplateButton => TemplateButton::oneTimePassword(str_repeat('1', 16)), 'at most 15'],
    'one carousel card' => [fn (): Template => Template::make()->cards(TemplateCard::image('1')), 'between 2 and 10'],
    'three card buttons' => [fn (): TemplateCard => TemplateCard::image('1')->button(TemplateButton::quickReply(0, 'a'))->button(TemplateButton::quickReply(1, 'b'))->button(TemplateButton::quickReply(2, 'c')), 'at most 2 buttons'],
]);

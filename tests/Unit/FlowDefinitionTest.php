<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Flows\FlowCategory;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Action;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\CheckboxGroup;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Component;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\DatePicker;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Dropdown;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\EmbeddedLink;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Footer;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\IfComponent;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Image;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\InputType;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\OptIn;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\RadioButtonsGroup;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\RawComponent;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\RichText;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\SwitchComponent;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\TextArea;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\TextBody;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\TextHeading;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\TextInput;
use KeruStudio\WhatsAppCloudApi\Flows\Json\DataApiVersion;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;
use KeruStudio\WhatsAppCloudApi\Flows\Json\FlowDefinition;
use KeruStudio\WhatsAppCloudApi\Flows\Json\FlowVersion;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Option;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Screen;

const TINY_PNG = 'iVBORw0KGgo=';

/**
 * The value as the JSON Meta receives, decoded.
 *
 * @return array<array-key, mixed>
 */
function asJson(JsonSerializable $value): array
{
    $decoded = json_decode((string) json_encode($value), true);

    return is_array($decoded) ? $decoded : [];
}

function finish(string $id = 'DONE'): Screen
{
    return Screen::make($id)->add(Footer::make('Done', Action::complete()))->terminal();
}

/**
 * A one-screen flow around the components.
 */
function flowOf(Component ...$components): FlowDefinition
{
    return FlowDefinition::make(Screen::make('ONLY')->add(...$components)->terminal());
}

it('builds a flow as Meta documents it', function (): void {
    $flow = FlowDefinition::make(
        Screen::make('WELCOME')
            ->title('Welcome')
            ->add(
                TextHeading::make('Book a massage'),
                TextInput::make('first_name', 'First name')->required(),
                RadioButtonsGroup::make('favourite_language', 'Language', [Option::make('en', 'English'), Option::make('lg', 'Luganda')]),
                Footer::make('Continue', Action::navigate('NEXT_SCREEN', [
                    'name' => Expression::form('first_name'),
                    'lang' => Expression::form('favourite_language'),
                ])),
            ),
        Screen::make('NEXT_SCREEN')
            ->data('name', 'Ana')
            ->data('lang', 'en')
            ->add(
                TextBody::make(Expression::concat('Hello ', Expression::data('name'))),
                Footer::make('Submit data', Action::complete(['name' => Expression::data('name')])),
            )
            ->terminal(),
    );

    expect(asJson($flow))->toBe([
        'version' => '7.3',
        'screens' => [
            [
                'id' => 'WELCOME',
                'title' => 'Welcome',
                'layout' => ['type' => 'SingleColumnLayout', 'children' => [
                    ['type' => 'TextHeading', 'text' => 'Book a massage'],
                    ['type' => 'TextInput', 'name' => 'first_name', 'label' => 'First name', 'required' => true],
                    ['type' => 'RadioButtonsGroup', 'name' => 'favourite_language', 'label' => 'Language', 'data-source' => [['id' => 'en', 'title' => 'English'], ['id' => 'lg', 'title' => 'Luganda']]],
                    ['type' => 'Footer', 'label' => 'Continue', 'on-click-action' => [
                        'name' => 'navigate',
                        'next' => ['type' => 'screen', 'name' => 'NEXT_SCREEN'],
                        'payload' => ['name' => '${form.first_name}', 'lang' => '${form.favourite_language}'],
                    ]],
                ]],
            ],
            [
                'id' => 'NEXT_SCREEN',
                'terminal' => true,
                'data' => ['name' => ['type' => 'string', '__example__' => 'Ana'], 'lang' => ['type' => 'string', '__example__' => 'en']],
                'layout' => ['type' => 'SingleColumnLayout', 'children' => [
                    ['type' => 'TextBody', 'text' => "`'Hello ' \${data.name}`"],
                    ['type' => 'Footer', 'label' => 'Submit data', 'on-click-action' => ['name' => 'complete', 'payload' => ['name' => '${data.name}']]],
                ]],
            ],
        ],
    ]);
});

it('sends an empty payload as a JSON object', function (): void {
    expect(json_encode(Action::complete()))->toBe('{"name":"complete","payload":{}}');
});

it('writes expressions in Flow JSON syntax', function (): void {
    expect((string) Expression::data('name'))->toBe('${data.name}')
        ->and((string) Expression::form('T&Cs'))->toBe('${form.T&Cs}')
        ->and((string) Expression::screenData('WELCOME', 'name'))->toBe('${screen.WELCOME.data.name}')
        ->and((string) Expression::screenForm('WELCOME', 'age'))->toBe('${screen.WELCOME.form.age}')
        ->and((string) Expression::concat(Expression::form('first_name'), ' you are ', Expression::form('age'), ' years old.'))
        ->toBe("`\${form.first_name} ' you are ' \${form.age} ' years old.'`")
        ->and(json_encode(['text' => Expression::concat('Ana`s house')]))->toBe('{"text":"`\'Ana\\\\`s house\'`"}')
        ->and((string) Expression::raw('${form.age} >= 18'))->toBe('${form.age} >= 18');
});

it('refuses expressions it cannot write', function (Closure $build, string $message): void {
    expect($build)->toThrow(InvalidRequest::class, $message);
})->with([
    'field with a dot' => [fn (): Expression => Expression::data('a.b'), "can't be empty"],
    'empty field' => [fn (): Expression => Expression::form(''), "can't be empty"],
    'straight quote' => [fn (): Expression => Expression::concat("Ana's"), 'straight quote'],
    'nothing to join' => [fn (): Expression => Expression::concat(), 'at least one part'],
    'blank raw' => [fn (): Expression => Expression::raw(' '), 'empty'],
]);

it('declares screen data from examples', function (): void {
    $screen = Screen::make('PICK')
        ->data('count', 3)
        ->data('open', true)
        ->data('options', [['id' => '1', 'title' => 'Swedish']])
        ->dataSchema('custom', ['type' => 'string', '__example__' => 'x'])
        ->add(TextBody::make('Pick one'));

    expect($screen->toArray()['data'])->toBe([
        'count' => ['type' => 'number', '__example__' => 3],
        'open' => ['type' => 'boolean', '__example__' => true],
        'options' => [
            'type' => 'array',
            'items' => ['type' => 'object', 'properties' => ['id' => ['type' => 'string'], 'title' => ['type' => 'string']]],
            '__example__' => [['id' => '1', 'title' => 'Swedish']],
        ],
        'custom' => ['type' => 'string', '__example__' => 'x'],
    ])
        ->and(fn (): Screen => $screen->data('nothing', null))->toThrow(InvalidRequest::class, 'no null')
        ->and(fn (): Screen => $screen->data('empty', []))->toThrow(InvalidRequest::class, 'example item');
});

it('writes screen options only when set', function (): void {
    $screen = Screen::make('SORRY')
        ->refreshOnBack()
        ->sensitive('pin', 'pin')
        ->add(Footer::make('Close', Action::complete()))
        ->terminal(success: false)
        ->toArray();

    expect($screen)->toMatchArray(['terminal' => true, 'success' => false, 'refresh_on_back' => true, 'sensitive' => ['pin']])
        ->and(finish()->toArray())->not->toHaveKeys(['success', 'title', 'data', 'sensitive', 'refresh_on_back']);
});

it('builds endpoint flows with routes', function (): void {
    $flow = FlowDefinition::make(
        Screen::make('PICK_TIME')->add(Footer::make('Next', Action::dataExchange(['time' => Expression::form('time')]))),
        finish('CONFIRM'),
    )
        ->withEndpoint()
        ->route('PICK_TIME', 'CONFIRM')
        ->route('CONFIRM')
        ->version(FlowVersion::V7_0);

    expect(asJson($flow))->toMatchArray([
        'version' => '7.0',
        'data_api_version' => '4.0',
        'routing_model' => ['PICK_TIME' => ['CONFIRM'], 'CONFIRM' => []],
    ]);
});

it('refuses flows Meta would reject', function (Closure $flow, string $message): void {
    expect(fn () => $flow()->toArray())->toThrow(InvalidRequest::class, $message);
})->with([
    'no screens' => [fn (): FlowDefinition => FlowDefinition::make(), 'at least one screen'],
    'duplicate screens' => [fn (): FlowDefinition => FlowDefinition::make(finish(), finish()), 'used twice'],
    'no terminal screen' => [fn (): FlowDefinition => FlowDefinition::make(Screen::make('A')->add(TextBody::make('Hi'))), 'terminal screen'],
    'unknown screen' => [fn (): FlowDefinition => FlowDefinition::make(Screen::make('A')->add(EmbeddedLink::make('Go', Action::navigate('B'))), finish()), 'unknown screen [B]'],
    'itself' => [fn (): FlowDefinition => FlowDefinition::make(Screen::make('A')->add(EmbeddedLink::make('Go', Action::navigate('A'))), finish()), 'itself'],
    'data exchange without endpoint' => [fn (): FlowDefinition => flowOf(Footer::make('Go', Action::dataExchange())), 'needs withEndpoint()'],
    'endpoint without routes' => [fn (): FlowDefinition => FlowDefinition::make(finish())->withEndpoint(), 'needs routes'],
    'routes without endpoint' => [fn (): FlowDefinition => FlowDefinition::make(finish())->route('DONE'), 'navigate actions route'],
    'unknown route' => [fn (): FlowDefinition => FlowDefinition::make(finish())->withEndpoint(DataApiVersion::V3_0)->route('DONE', 'ELSEWHERE'), 'unknown screen [ELSEWHERE]'],
    'route from unknown screen' => [fn (): FlowDefinition => FlowDefinition::make(finish())->withEndpoint()->route('ELSEWHERE', 'DONE'), 'unknown screen [ELSEWHERE]'],
    'route to itself' => [fn (): FlowDefinition => FlowDefinition::make(finish())->withEndpoint()->route('DONE', 'DONE'), 'itself'],
    'too many routes' => [fn (): FlowDefinition => FlowDefinition::make(...screens(12))->withEndpoint()->route('S', ...array_map(fn (int $i): string => 'S'.str_repeat('X', $i), range(1, 11))), 'at most 10'],
    'rich text with others' => [fn (): FlowDefinition => flowOf(RichText::make('# Terms'), TextBody::make('Hi'), Footer::make('OK', Action::complete())), 'can only also hold RichText and Footer'],
    'rich text with footer before 6.3' => [fn (): FlowDefinition => flowOf(RichText::make(['# Terms']), Footer::make('OK', Action::complete()))->version(FlowVersion::V6_2), 'only also hold RichText in'],
    'pattern before 6.2' => [fn (): FlowDefinition => flowOf(TextInput::make('code', 'Code')->pattern('[A-Z]\d{3}', 'Like A123'), Footer::make('OK', Action::complete()))->version(FlowVersion::V6_1), 'need Flow JSON 6.2'],
]);

/**
 * A terminal screen `S` and screens `SX`, `SXX`… to route to.
 *
 * @return list<Screen>
 */
function screens(int $count): array
{
    return [finish('S'), ...array_map(fn (int $i): Screen => finish('S'.str_repeat('X', $i)), range(1, $count - 1))];
}

it('refuses screens Meta would reject', function (Closure $screen, string $message): void {
    expect(fn () => $screen()->toArray())->toThrow(InvalidRequest::class, $message);
})->with([
    'no components' => [fn (): Screen => Screen::make('A'), 'at least one component'],
    'terminal without footer' => [fn (): Screen => Screen::make('A')->add(TextBody::make('Hi'))->terminal(), 'needs a footer'],
    'two footers' => [fn (): Screen => Screen::make('A')->add(Footer::make('A', Action::complete()), Footer::make('B', Action::complete())), 'at most 1 Footer'],
    'four images' => [fn (): Screen => Screen::make('A')->add(...array_fill(0, 4, Image::make(TINY_PNG))), 'at most 3 Image'],
    'three links' => [fn (): Screen => Screen::make('A')->add(...array_fill(0, 3, EmbeddedLink::make('More', Action::openUrl('https://example.com')))), 'at most 2 EmbeddedLink'],
    'too many components' => [fn (): Screen => Screen::make('A')->add(...array_fill(0, 51, TextBody::make('Hi'))), 'at most 50 components'],
    'shared names' => [fn (): Screen => Screen::make('A')->add(TextInput::make('name', 'Name'), IfComponent::make('${form.x}', [TextArea::make('name', 'Name')])), 'sharing the name name'],
]);

it('counts one branch of an If or Switch towards screen limits', function (): void {
    $screen = Screen::make('A')->add(
        IfComponent::make(Expression::raw('${form.agree}'), [Footer::make('Yes', Action::complete())], [Footer::make('No', Action::complete())]),
        SwitchComponent::make(Expression::form('size'), ['s' => [Image::make(TINY_PNG)], 'l' => [Image::make(TINY_PNG), Image::make(TINY_PNG)]]),
        Image::make(TINY_PNG),
    )->terminal();

    expect($screen->toArray()['layout']['children'])->toHaveCount(3);
});

it('refuses invalid screen IDs', function (string $id): void {
    expect(fn (): Screen => Screen::make($id))->toThrow(InvalidRequest::class, 'letters and underscores');
})->with(['SUCCESS', 'STEP_1', 'with space', '']);

it('checks components against Meta\'s limits', function (Closure $build, string $message): void {
    expect($build)->toThrow(InvalidRequest::class, $message);
})->with([
    'long heading' => [fn (): TextHeading => TextHeading::make(str_repeat('a', 81)), 'heading'],
    'blank body' => [fn (): TextBody => TextBody::make(' '), 'body text'],
    'long input label' => [fn (): TextInput => TextInput::make('a', str_repeat('a', 21)), 'input label'],
    'long input error' => [fn (): TextInput => TextInput::make('a', 'A')->errorMessage(str_repeat('a', 31)), 'error message'],
    'pattern on email' => [fn (): TextInput => TextInput::make('a', 'A')->inputType(InputType::Email)->pattern('x', 'Hint'), 'only fits'],
    'email after pattern' => [fn (): TextInput => TextInput::make('a', 'A')->pattern('x', 'Hint')->inputType(InputType::Email), "can't have a pattern"],
    'no options' => [fn (): CheckboxGroup => CheckboxGroup::make('a', 'A', []), 'between 1 and 20'],
    'too many options' => [fn (): RadioButtonsGroup => RadioButtonsGroup::make('a', 'A', array_map(fn (int $i): Option => Option::make("{$i}", "Option {$i}"), range(1, 21))), 'between 1 and 20'],
    'too many image options' => [fn (): Dropdown => Dropdown::make('a', 'A', array_map(fn (int $i): Option => Option::make("{$i}", "Option {$i}")->image(TINY_PNG), range(1, 101))), 'between 1 and 100'],
    'long option title' => [fn (): Option => Option::make('a', str_repeat('a', 31)), 'option title'],
    'option image not base64' => [fn (): Option => Option::make('a', 'A')->image('not base64!'), 'base64'],
    'footer opening a URL' => [fn (): Footer => Footer::make('Go', Action::openUrl('https://example.com')), 'must be one of: navigate, complete, data_exchange'],
    'long footer caption' => [fn (): Footer => Footer::make('Go', Action::complete())->centerCaption(str_repeat('a', 16)), 'center caption'],
    'link completing' => [fn (): EmbeddedLink => EmbeddedLink::make('Done', Action::complete()), 'must be one of'],
    'long link' => [fn (): EmbeddedLink => EmbeddedLink::make(str_repeat('a', 26), Action::navigate('A')), 'link text'],
    'long opt-in' => [fn (): OptIn => OptIn::make('a', str_repeat('a', 121)), 'opt-in label'],
    'select navigating' => [fn (): Dropdown => Dropdown::make('a', 'A', Expression::data('options'))->onSelect(Action::navigate('B')), 'must be one of: data_exchange, update_data'],
    'date picker updating data' => [fn (): DatePicker => DatePicker::make('a', 'A')->onSelect(Action::updateData(['x' => 1])), 'must be one of: data_exchange'],
    'impossible date' => [fn (): DatePicker => DatePicker::make('a', 'A')->minDate('2026-02-30'), 'real date'],
    'image not base64' => [fn (): Image => Image::make('not base64!'), 'base64'],
    'flat image' => [fn (): Image => Image::make(TINY_PNG)->aspectRatio(0.0), 'above zero'],
    'empty rich text' => [fn (): RichText => RichText::make([]), 'empty'],
    'empty If' => [fn (): IfComponent => IfComponent::make('${form.a}', []), 'empty'],
    'footer in one branch' => [fn (): IfComponent => IfComponent::make('${form.a}', [Footer::make('Go', Action::complete())]), 'needs one in the other'],
    'nested footer' => [fn (): IfComponent => IfComponent::make('${form.a}', [IfComponent::make('${form.b}', [Footer::make('Go', Action::complete())], [Footer::make('No', Action::complete())])]), 'first level'],
    'If nested 4 deep' => [fn (): IfComponent => IfComponent::make('${form.a}', [IfComponent::make('${form.b}', [IfComponent::make('${form.c}', [IfComponent::make('${form.d}', [TextBody::make('Deep')])])])]), 'at most 3 deep'],
    'empty Switch' => [fn (): SwitchComponent => SwitchComponent::make(Expression::form('a'), []), 'empty'],
    'empty update' => [fn (): Action => Action::updateData([]), 'empty'],
    'invalid URL' => [fn (): Action => Action::openUrl('not a url'), 'valid URL'],
    'typeless raw component' => [fn (): RawComponent => RawComponent::of(['label' => 'x']), 'needs a type'],
]);

it('writes component properties under Meta\'s names', function (): void {
    expect(asJson(TextInput::make('code', 'Code')->inputType(InputType::Passcode)->pattern('\d{4}', 'Four digits')->minChars(4)->maxChars(4)->initValue('0000')->errorMessage('Wrong code')->visible(Expression::form('wants_code'))))
        ->toBe(['type' => 'TextInput', 'name' => 'code', 'label' => 'Code', 'input-type' => 'passcode', 'pattern' => '\d{4}', 'helper-text' => 'Four digits', 'min-chars' => 4, 'max-chars' => 4, 'init-value' => '0000', 'error-message' => 'Wrong code', 'visible' => '${form.wants_code}'])
        ->and(asJson(DatePicker::make('day', 'Day')->minDate(new DateTimeImmutable('2026-12-04 18:00'))->maxDate('2026-12-31')->unavailableDates(['2026-12-25'])->onSelect(Action::dataExchange())))
        ->toBe(['type' => 'DatePicker', 'name' => 'day', 'label' => 'Day', 'min-date' => '2026-12-04', 'max-date' => '2026-12-31', 'unavailable-dates' => ['2026-12-25'], 'on-select-action' => ['name' => 'data_exchange', 'payload' => []]])
        ->and(asJson(CheckboxGroup::make('extras', 'Extras', [Option::make('oil', 'Hot oil')->description('Warm aromatic oil')->metadata('+10k')->enabled(false)])->minSelected(1)->maxSelected(1)->onSelect(Action::updateData(['note' => Expression::form('extras')]))))
        ->toBe(['type' => 'CheckboxGroup', 'name' => 'extras', 'label' => 'Extras', 'data-source' => [['id' => 'oil', 'title' => 'Hot oil', 'description' => 'Warm aromatic oil', 'metadata' => '+10k', 'enabled' => false]], 'min-selected-items' => 1, 'max-selected-items' => 1, 'on-select-action' => ['name' => 'update_data', 'payload' => ['note' => '${form.extras}']]])
        ->and(asJson(TextBody::make('**Paid**')->bold()->strikethrough()->markdown()))
        ->toBe(['type' => 'TextBody', 'text' => '**Paid**', 'font-weight' => 'bold', 'strikethrough' => true, 'markdown' => true])
        ->and(asJson(OptIn::make('T&Cs', 'I agree to the terms.')->required()->readMore(Action::openUrl('https://www.whatsapp.com/'))))
        ->toBe(['type' => 'OptIn', 'name' => 'T&Cs', 'label' => 'I agree to the terms.', 'required' => true, 'on-click-action' => ['name' => 'open_url', 'url' => 'https://www.whatsapp.com/']])
        ->and(asJson(RawComponent::of(['type' => 'NavigationList', 'name' => 'menu', 'list-items' => Expression::data('items')])))
        ->toBe(['type' => 'NavigationList', 'name' => 'menu', 'list-items' => '${data.items}']);
});

it('keeps footer captions either centred or at the sides', function (): void {
    $footer = Footer::make('Pay', Action::complete());

    expect(asJson($footer->centerCaption('Total')->captions('Total', '50,000')))->toMatchArray(['left-caption' => 'Total', 'right-caption' => '50,000'])
        ->and(asJson($footer->captions('Total', '50,000')->centerCaption('Total')))->not->toHaveKeys(['left-caption', 'right-caption'])
        ->and(asJson($footer->captions('Total', '50,000')->centerCaption('Total')))->toHaveKey('center-caption', 'Total');
});

it('creates a flow from a definition', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['id' => '1', 'success' => true, 'validation_errors' => []])]);
    $definition = FlowDefinition::make(finish());

    $client->flows()->create('Booking', [FlowCategory::AppointmentBooking], $definition);

    expect(json_decode((string) $graph->body()['flow_json'], true))->toBe(asJson($definition));
});

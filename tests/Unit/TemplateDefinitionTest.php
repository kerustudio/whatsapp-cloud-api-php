<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Body;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Button;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Footer;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Header;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\SupportedApp;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateDefinition;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateUpdate;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateCategory;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateStatus;

it('builds Meta\'s named parameter example', function (): void {
    $template = TemplateDefinition::utility('order_confirmation', 'en_US')
        ->body(Body::text('Thank you, {{first_name}}! Your order number is {{order_number}}.', [
            'order_number' => '860198-230332',
            'first_name' => 'Pablo',
        ]));

    expect($template->toArray())->toBe([
        'name' => 'order_confirmation',
        'language' => 'en_US',
        'category' => 'UTILITY',
        'parameter_format' => 'NAMED',
        'components' => [[
            'type' => 'BODY',
            'text' => 'Thank you, {{first_name}}! Your order number is {{order_number}}.',
            'example' => ['body_text_named_params' => [
                ['param_name' => 'first_name', 'example' => 'Pablo'],
                ['param_name' => 'order_number', 'example' => '860198-230332'],
            ]],
        ]],
    ]);
});

it('builds Meta\'s seasonal promotion example with positional variables, in component order', function (): void {
    $template = TemplateDefinition::marketing('seasonal_promotion', 'en_US')
        ->buttons(Button::quickReply('Unsubscribe from Promos'), Button::quickReply('Unsubscribe from All'))
        ->footer(Footer::text('Use the buttons below to manage your marketing subscriptions'))
        ->body(Body::text('Shop now through {{1}} and use code {{2}} to get {{3}} off of all merchandise.', ['the end of April', '25OFF', '25%']))
        ->header(Header::text('Our {{1}} is on!', ['Spring Sale']));

    expect($template->toArray())->toBe([
        'name' => 'seasonal_promotion',
        'language' => 'en_US',
        'category' => 'MARKETING',
        'parameter_format' => 'POSITIONAL',
        'components' => [
            ['type' => 'HEADER', 'format' => 'TEXT', 'text' => 'Our {{1}} is on!', 'example' => ['header_text' => ['Spring Sale']]],
            ['type' => 'BODY', 'text' => 'Shop now through {{1}} and use code {{2}} to get {{3}} off of all merchandise.', 'example' => ['body_text' => [['the end of April', '25OFF', '25%']]]],
            ['type' => 'FOOTER', 'text' => 'Use the buttons below to manage your marketing subscriptions'],
            ['type' => 'BUTTONS', 'buttons' => [
                ['type' => 'QUICK_REPLY', 'text' => 'Unsubscribe from Promos'],
                ['type' => 'QUICK_REPLY', 'text' => 'Unsubscribe from All'],
            ]],
        ],
    ]);
});

it('leaves out the parameter format when there are no variables', function (): void {
    expect(TemplateDefinition::utility('hello', 'en')->body(Body::text('Hello!'))->toArray())->not->toHaveKey('parameter_format');
});

it('builds media and location headers', function (Header $header, array $expected): void {
    expect($header->toArray())->toBe($expected);
})->with([
    'image' => [Header::image('4::aW...'), ['type' => 'HEADER', 'format' => 'IMAGE', 'example' => ['header_handle' => ['4::aW...']]]],
    'video' => [Header::video('4::dm...'), ['type' => 'HEADER', 'format' => 'VIDEO', 'example' => ['header_handle' => ['4::dm...']]]],
    'document' => [Header::document('4::ZG...'), ['type' => 'HEADER', 'format' => 'DOCUMENT', 'example' => ['header_handle' => ['4::ZG...']]]],
    'gif' => [Header::gif('4::Z2...'), ['type' => 'HEADER', 'format' => 'GIF', 'example' => ['header_handle' => ['4::Z2...']]]],
    'location' => [Header::location(), ['type' => 'HEADER', 'format' => 'LOCATION']],
]);

it('builds every kind of button', function (Button $button, array $expected): void {
    expect($button->toArray())->toBe($expected);
})->with([
    'url' => [Button::url('Shop Now', 'https://www.luckyshrub.com/shop/'), ['type' => 'URL', 'text' => 'Shop Now', 'url' => 'https://www.luckyshrub.com/shop/']],
    'url with variable' => [
        Button::url('Shop Now', 'https://www.luckyshrub.com/shop?promo={{1}}', 'https://www.luckyshrub.com/shop?promo=summer2023'),
        ['type' => 'URL', 'text' => 'Shop Now', 'url' => 'https://www.luckyshrub.com/shop?promo={{1}}', 'example' => ['https://www.luckyshrub.com/shop?promo=summer2023']],
    ],
    'phone' => [Button::phoneNumber('Call', '15550051310'), ['type' => 'PHONE_NUMBER', 'text' => 'Call', 'phone_number' => '15550051310']],
    'copy code' => [Button::copyCode('250FF'), ['type' => 'COPY_CODE', 'example' => '250FF']],
    'flow to a screen' => [Button::flow('Sign up', '1234567890', 'WELCOME_SCREEN'), ['type' => 'FLOW', 'text' => 'Sign up', 'flow_id' => '1234567890', 'flow_action' => 'navigate', 'navigate_screen' => 'WELCOME_SCREEN']],
    'flow by endpoint' => [Button::flow('Book', '1234567890'), ['type' => 'FLOW', 'text' => 'Book', 'flow_id' => '1234567890', 'flow_action' => 'data_exchange']],
    'inline flow' => [Button::flowJson('Sign up', '{"version":"3.1","screens":[]}', 'WELCOME'), ['type' => 'FLOW', 'text' => 'Sign up', 'flow_json' => '{"version":"3.1","screens":[]}', 'flow_action' => 'navigate', 'navigate_screen' => 'WELCOME']],
    'copy code otp' => [Button::copyCodeOtp('Copy Code'), ['type' => 'OTP', 'otp_type' => 'copy_code', 'text' => 'Copy Code']],
    'one tap otp' => [
        Button::oneTapOtp([SupportedApp::android('com.example.luckyshrub', 'K8a/AINcGX7')], autofillText: 'Autofill'),
        ['type' => 'OTP', 'otp_type' => 'one_tap', 'autofill_text' => 'Autofill', 'supported_apps' => [['package_name' => 'com.example.luckyshrub', 'signature_hash' => 'K8a/AINcGX7']]],
    ],
    'zero tap otp' => [
        Button::zeroTapOtp([SupportedApp::android('com.example.luckyshrub', 'K8a/AINcGX7')], termsAccepted: true),
        ['type' => 'OTP', 'otp_type' => 'zero_tap', 'supported_apps' => [['package_name' => 'com.example.luckyshrub', 'signature_hash' => 'K8a/AINcGX7']], 'zero_tap_terms_accepted' => true],
    ],
]);

it('builds Meta\'s copy code authentication example', function (): void {
    $template = TemplateDefinition::authentication('authentication_code_copy_code_button', 'en_US')
        ->timeToLive(60)
        ->body(Body::authentication())
        ->footer(Footer::codeExpiration(5))
        ->buttons(Button::copyCodeOtp('Copy Code'));

    expect($template->toArray())->toBe([
        'name' => 'authentication_code_copy_code_button',
        'language' => 'en_US',
        'category' => 'AUTHENTICATION',
        'components' => [
            ['type' => 'BODY', 'add_security_recommendation' => true],
            ['type' => 'FOOTER', 'code_expiration_minutes' => 5],
            ['type' => 'BUTTONS', 'buttons' => [['type' => 'OTP', 'otp_type' => 'copy_code', 'text' => 'Copy Code']]],
        ],
        'message_send_ttl_seconds' => 60,
    ]);
});

it('lets Meta change the category when asked', function (): void {
    expect(TemplateDefinition::utility('hi', 'en')->body(Body::text('Hi'))->allowCategoryChange()->toArray())
        ->toHaveKey('allow_category_change', true);
});

it('refuses templates Meta would reject', function (Closure $build, string $message): void {
    expect(fn () => $build())->toThrow(InvalidRequest::class, $message);
})->with([
    'uppercase name' => [fn (): TemplateDefinition => TemplateDefinition::utility('Order', 'en'), 'lowercase letters, digits and underscores'],
    'long name' => [fn (): TemplateDefinition => TemplateDefinition::utility(str_repeat('a', 513), 'en'), 'at most 512'],
    'blank language' => [fn (): TemplateDefinition => TemplateDefinition::utility('order', ' '), 'template language is empty'],
    'free service' => [fn (): TemplateDefinition => TemplateDefinition::make('order', 'en', TemplateCategory::FreeService), 'assigned by Meta'],
    'no body' => [fn (): array => TemplateDefinition::utility('order', 'en')->toArray(), 'needs a body'],
    'header without body' => [fn (): array => TemplateDefinition::utility('order', 'en')->header(Header::location())->toArray(), 'needs a body'],
    'long header' => [fn (): Header => Header::text(str_repeat('a', 61)), 'at most 60'],
    'two header variables' => [fn (): Header => Header::text('{{1}} and {{2}}', ['a', 'b']), 'at most 1 variable'],
    'long body' => [fn (): Body => Body::text(str_repeat('a', 1025)), 'at most 1024'],
    'missing example' => [fn (): Body => Body::text('Hi {{1}}'), 'needs a list of 1 example value'],
    'too many examples' => [fn (): Body => Body::text('Hi {{1}}', ['a', 'b']), 'needs a list of 1 example value'],
    'examples without variables' => [fn (): Body => Body::text('Hi', ['a']), 'has examples but no variables'],
    'blank example' => [fn (): Body => Body::text('Hi {{1}}', [' ']), 'body text example is empty'],
    'positional out of order' => [fn (): Body => Body::text('{{2}} {{1}}', ['a', 'b']), 'in order'],
    'positional gap' => [fn (): Body => Body::text('{{1}} {{3}}', ['a', 'b']), 'in order'],
    'mixed variables' => [fn (): Body => Body::text('{{1}} {{name}}', ['a', 'b']), 'mixes named and positional'],
    'repeated variable' => [fn (): Body => Body::text('{{name}} {{name}}', ['name' => 'a']), 'more than once'],
    'odd variable' => [fn (): Body => Body::text('Hi {{First Name}}', ['First Name' => 'a']), 'lowercase words with underscores'],
    'named examples missing' => [fn (): Body => Body::text('{{first_name}} {{last_name}}', ['first_name' => 'a']), 'missing [last_name]'],
    'named example unknown' => [fn (): Body => Body::text('{{first_name}}', ['first_name' => 'a', 'nick' => 'b']), 'unknown [nick]'],
    'mixed across components' => [fn (): array => TemplateDefinition::utility('o', 'en')->header(Header::text('Hi {{name}}', ['name' => 'a']))->body(Body::text('Order {{1}}', ['1']))->toArray(), 'across its components'],
    'long footer' => [fn (): Footer => Footer::text(str_repeat('a', 61)), 'at most 60'],
    'code expiration' => [fn (): Footer => Footer::codeExpiration(91), 'between 1 and 90'],
    'long button' => [fn (): Button => Button::quickReply(str_repeat('a', 26)), 'at most 25'],
    'url variable inside' => [fn (): Button => Button::url('Go', 'https://example.com/{{1}}/x', 'https://example.com/1/x'), 'at the end'],
    'url two variables' => [fn (): Button => Button::url('Go', 'https://example.com/{{1}}{{2}}', 'x'), 'one variable only'],
    'url named variable' => [fn (): Button => Button::url('Go', 'https://example.com/{{order_id}}', 'x'), 'one variable only'],
    'url without example' => [fn (): Button => Button::url('Go', 'https://example.com/{{1}}'), 'needs an example'],
    'url needless example' => [fn (): Button => Button::url('Go', 'https://example.com', 'https://example.com'), 'no variable'],
    'long copy code' => [fn (): Button => Button::copyCode(str_repeat('a', 21)), 'at most 20'],
    'bad flow json' => [fn (): Button => Button::flowJson('Go', '{nope'), 'not valid JSON'],
    'one tap without apps' => [fn (): Button => Button::oneTapOtp([]), 'needs at least one supported app'],
    'zero tap terms' => [fn (): Button => Button::zeroTapOtp([SupportedApp::android('com.example.app', 'K8a/AINcGX7')], termsAccepted: false), 'zero-tap terms'],
    'package name' => [fn (): SupportedApp => SupportedApp::android('luckyshrub', 'K8a/AINcGX7'), 'two or more dot-separated segments'],
    'signature hash' => [fn (): SupportedApp => SupportedApp::android('com.example.app', 'short'), 'exactly 11'],
    'eleven buttons' => [fn (): TemplateDefinition => TemplateDefinition::marketing('o', 'en')->buttons(...array_fill(0, 11, Button::quickReply('Hi'))), 'between 1 and 10'],
    'three url buttons' => [fn (): TemplateDefinition => TemplateDefinition::marketing('o', 'en')->buttons(Button::url('A', 'https://a.com'), Button::url('B', 'https://b.com'), Button::url('C', 'https://c.com')), 'at most 2 url buttons'],
    'two phone buttons' => [fn (): TemplateDefinition => TemplateDefinition::marketing('o', 'en')->buttons(Button::phoneNumber('A', '1'), Button::phoneNumber('B', '2')), 'at most 1 phone number button'],
    'split quick replies' => [fn (): TemplateDefinition => TemplateDefinition::marketing('o', 'en')->buttons(Button::quickReply('A'), Button::url('B', 'https://b.com'), Button::quickReply('C')), 'keep quick replies together'],
    'otp with others' => [fn (): TemplateDefinition => TemplateDefinition::authentication('o', 'en')->buttons(Button::copyCodeOtp(), Button::quickReply('No')), 'one-time password button only'],
    'authentication without otp' => [fn (): array => TemplateDefinition::authentication('o', 'en')->body(Body::authentication())->toArray(), 'needs Body::authentication() and a one-time password button'],
    'authentication with text body' => [fn (): array => TemplateDefinition::authentication('o', 'en')->body(Body::text('Code'))->buttons(Button::copyCodeOtp())->toArray(), 'needs Body::authentication()'],
    'otp in utility' => [fn (): array => TemplateDefinition::utility('o', 'en')->body(Body::text('Hi'))->buttons(Button::copyCodeOtp())->toArray(), 'cannot use the authentication body'],
    'authentication header' => [fn (): array => TemplateDefinition::authentication('o', 'en')->header(Header::text('Code'))->body(Body::authentication())->buttons(Button::copyCodeOtp())->toArray(), 'cannot have a header'],
    'authentication ttl' => [fn (): TemplateDefinition => TemplateDefinition::authentication('o', 'en')->timeToLive(901), 'between 30 and 900 seconds, or -1'],
    'utility ttl' => [fn (): TemplateDefinition => TemplateDefinition::utility('o', 'en')->timeToLive(29), 'between 30 and 43200'],
    'marketing ttl' => [fn (): TemplateDefinition => TemplateDefinition::marketing('o', 'en')->timeToLive(-1), 'between 43200 and 2592000 seconds, not -1'],
]);

it('accepts the documented time-to-live edges', function (TemplateCategory $category, int $seconds): void {
    expect(TemplateDefinition::make('o', 'en', $category)->timeToLive($seconds))->toBeInstanceOf(TemplateDefinition::class);
})->with([
    [TemplateCategory::Authentication, 30], [TemplateCategory::Authentication, 900], [TemplateCategory::Authentication, -1],
    [TemplateCategory::Utility, 43200], [TemplateCategory::Utility, -1],
    [TemplateCategory::Marketing, 43200], [TemplateCategory::Marketing, 2592000],
]);

it('allows a URL variable in a template with named variables', function (): void {
    $template = TemplateDefinition::utility('o', 'en')
        ->body(Body::text('Order {{order_id}} shipped', ['order_id' => '860198']))
        ->buttons(Button::url('Track', 'https://example.com/track/{{1}}', 'https://example.com/track/860198'));

    expect($template->toArray()['parameter_format'])->toBe('NAMED');
});

it('knows which statuses Meta lets you edit', function (TemplateStatus $status, bool $editable): void {
    expect($status->isEditable())->toBe($editable);
})->with([
    [TemplateStatus::Approved, true], [TemplateStatus::Rejected, true], [TemplateStatus::Paused, true],
    [TemplateStatus::Pending, false], [TemplateStatus::Disabled, false], [TemplateStatus::InAppeal, false],
]);

it('keeps definitions immutable', function (): void {
    $base = TemplateDefinition::utility('o', 'en');
    $withBody = $base->body(Body::text('Hi'));

    expect(fn (): array => $base->toArray())->toThrow(InvalidRequest::class)
        ->and($withBody->toArray()['components'])->toHaveCount(1);
});

it('describes changes to an existing template', function (): void {
    $update = TemplateUpdate::make()
        ->category(TemplateCategory::Marketing)
        ->body(Body::text('Shop now through {{1}}', ['the end of April']))
        ->timeToLive(-1);

    expect($update->toArray())->toBe([
        'category' => 'MARKETING',
        'parameter_format' => 'POSITIONAL',
        'components' => [['type' => 'BODY', 'text' => 'Shop now through {{1}}', 'example' => ['body_text' => [['the end of April']]]]],
        'message_send_ttl_seconds' => -1,
    ])
        ->and(fn (): array => TemplateUpdate::make()->toArray())->toThrow(InvalidRequest::class, 'changes nothing')
        ->and(fn (): TemplateUpdate => TemplateUpdate::make()->timeToLive(10))->toThrow(InvalidRequest::class, 'between 30 and 2592000')
        ->and(fn (): array => TemplateUpdate::make()->footer(Footer::text('Bye'))->toArray())->toThrow(InvalidRequest::class, 'needs a body');
});

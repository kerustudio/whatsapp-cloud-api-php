<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Calling\CallPermissionStatus;
use KeruStudio\WhatsAppCloudApi\Commerce\DeliveryAddress;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\AddressMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\CallPermissionRequest;
use KeruStudio\WhatsAppCloudApi\Routing\Filter;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Body;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Button;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Footer;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Header;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateDefinition;
use KeruStudio\WhatsAppCloudApi\Testing\CallPermissionsFake;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\AddressReply;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\CallPermissionReply;

const ADDRESS_BODY = "Thanks for your order! Tell us what address you'd like this order delivered to.";

it('asks for an address in India by default', function (): void {
    expect(AddressMessage::to('+919876543210')->body(ADDRESS_BODY)->toArray()['interactive'])->toBe([
        'type' => 'address_message',
        'body' => ['text' => ADDRESS_BODY],
        'action' => ['name' => 'address_message', 'parameters' => ['country' => 'IN']],
    ]);
});

it('prefills, offers saved addresses and marks errors as Meta documents', function (): void {
    $saved = AddressMessage::to('919876543210')->body(ADDRESS_BODY)->savedAddress('address1', new DeliveryAddress(
        name: 'CUSTOMER_NAME',
        phoneNumber: '+919876543210',
        pinCode: '400063',
        floorNumber: '8',
        buildingName: '',
        address: 'Wing A, Cello Triumph,IB Patel Rd',
        landmarkArea: 'Goregaon',
        city: 'Mumbai',
    ));

    $retry = AddressMessage::to('919876543210')->body(ADDRESS_BODY)
        ->prefill(new DeliveryAddress(name: 'CUSTOMER_NAME', phoneNumber: '+919876543210', pinCode: '666666', address: 'Some other location', city: 'Delhi'))
        ->invalid('in_pin_code', 'We could not locate this pin code.');

    expect($saved->toArray()['interactive']['action']['parameters'])->toBe([
        'country' => 'IN',
        'saved_addresses' => [[
            'id' => 'address1',
            'value' => [
                'name' => 'CUSTOMER_NAME',
                'phone_number' => '+919876543210',
                'in_pin_code' => '400063',
                'floor_number' => '8',
                'building_name' => '',
                'address' => 'Wing A, Cello Triumph,IB Patel Rd',
                'landmark_area' => 'Goregaon',
                'city' => 'Mumbai',
            ],
        ]],
    ])
        ->and($retry->toArray()['interactive']['action']['parameters'])->toBe([
            'country' => 'IN',
            'values' => ['name' => 'CUSTOMER_NAME', 'phone_number' => '+919876543210', 'in_pin_code' => '666666', 'address' => 'Some other location', 'city' => 'Delhi'],
            'validation_errors' => ['in_pin_code' => 'We could not locate this pin code.'],
        ]);
});

it('enforces address message rules', function (Closure $build, string $message): void {
    expect($build)->toThrow(InvalidMessage::class, $message);
})->with([
    'no body' => [fn (): array => AddressMessage::to('919876543210')->toArray(), 'body'],
    'long pin code' => [fn (): AddressMessage => AddressMessage::to('919876543210')->prefill(new DeliveryAddress(pinCode: '4000631')), 'at most 6'],
    'unknown field' => [fn (): AddressMessage => AddressMessage::to('919876543210')->invalid('zip', 'Wrong'), 'not one of the address message fields'],
    'bad country' => [fn (): AddressMessage => AddressMessage::to('919876543210')->country('India'), 'two-letter'],
]);

it('reads the address a user sends back', function (): void {
    $reply = firstMessage('interactive-address-reply');

    expect($reply)->toBeInstanceOf(AddressReply::class)
        ->and($reply->isSavedAddress())->toBeTrue()
        ->and($reply->savedAddressId)->toBe('address1')
        ->and($reply->address->pinCode)->toBe('400063')
        ->and($reply->address->landmarkArea)->toBe('Goregaon')
        ->and($reply->address->buildingName)->toBeNull()
        ->and($reply->address->toArray())->not->toHaveKey('building_name')
        ->and($reply->address->state)->toBeNull()
        ->and($reply->summary)->toStartWith('CUSTOMER_NAME')
        ->and(Filter::of(AddressReply::class)->match($reply))->toBe([])
        ->and(Filter::flow()->match($reply))->toBeNull();
});

it('asks permission to call, with optional context', function (): void {
    expect(CallPermissionRequest::to('US.13491208655302741918')->body('We would like to call you to help support your query on Order No: ON-12853.')->toArray())->toBe([
        'messaging_product' => 'whatsapp',
        'recipient_type' => 'individual',
        'recipient' => 'US.13491208655302741918',
        'type' => 'interactive',
        'interactive' => [
            'type' => 'call_permission_request',
            'body' => ['text' => 'We would like to call you to help support your query on Order No: ON-12853.'],
            'action' => ['name' => 'call_permission_request'],
        ],
    ])
        ->and(CallPermissionRequest::to('16505551234')->toArray()['interactive'])->toBe(['type' => 'call_permission_request', 'action' => ['name' => 'call_permission_request']]);
});

it('defines Meta\'s call permission request templates', function (): void {
    $template = TemplateDefinition::utility('order_support_call', 'en_US')
        ->body(Body::text('Hi {{first_name}}, we would like to call you to assist with your recent order. Our support team is ready to help.', ['first_name' => 'Pablo']))
        ->callPermissionRequest();

    expect($template->toArray())->toBe([
        'name' => 'order_support_call',
        'language' => 'en_US',
        'category' => 'UTILITY',
        'parameter_format' => 'NAMED',
        'components' => [
            ['type' => 'BODY', 'text' => 'Hi {{first_name}}, we would like to call you to assist with your recent order. Our support team is ready to help.', 'example' => ['body_text_named_params' => [['param_name' => 'first_name', 'example' => 'Pablo']]]],
            ['type' => 'call_permission_request'],
        ],
    ])
        ->and(TemplateDefinition::marketing('a', 'en')->header(Header::text('Order {{1}}', ['ON-1']))->body(Body::text('Can we call?'))->footer(Footer::text('Talk soon'))->callPermissionRequest()->toArray()['components'])
        ->toHaveCount(4);
});

it('enforces call permission template rules', function (Closure $build, string $message): void {
    expect(fn () => $build()->toArray())->toThrow(InvalidRequest::class, $message);
})->with([
    'with buttons' => [fn (): TemplateDefinition => TemplateDefinition::utility('a', 'en')->body(Body::text('Hi'))->buttons(Button::quickReply('Yes'))->callPermissionRequest(), "can't be combined"],
]);

it('reads call permission replies', function (): void {
    $reply = firstMessage('interactive-call-permission-reply');

    expect($reply)->toBeInstanceOf(CallPermissionReply::class)
        ->and($reply->isAccepted())->toBeTrue()
        ->and($reply->isPermanent)->toBeFalse()
        ->and($reply->isAutomatic())->toBeFalse()
        ->and($reply->expiresAt?->getTimestamp())->toBe(1768550400)
        ->and($reply->context?->messageId)->toBe('wamid.gBGGFlaCmZ9plHrf2Mh-o');
});

it('looks up call permissions by phone number or BSUID', function (): void {
    [$client, $graph] = fakeGraph([
        graphJson([
            'messaging_product' => 'whatsapp',
            'permission' => ['status' => 'temporary', 'expiration_time' => 1745343479],
            'actions' => [
                ['action_name' => 'send_call_permission_request', 'can_perform_action' => true, 'limits' => [
                    ['time_period' => 'PT24H', 'max_allowed' => 1, 'current_usage' => 0],
                    ['time_period' => 'P7D', 'max_allowed' => 2, 'current_usage' => 1],
                ]],
                ['action_name' => 'start_call', 'can_perform_action' => false, 'limits' => [
                    ['time_period' => 'PT24H', 'max_allowed' => 5, 'current_usage' => 5, 'limit_expiration_time' => 1745622600],
                ]],
            ],
        ]),
        graphJson(['permission' => ['status' => 'no_permission'], 'actions' => []]),
    ]);

    $permission = $client->callPermissions()->retrieve('+1 305 776 5456');
    $byBsuid = $client->callPermissions()->retrieve(User::withBsuid('US.13491208655302741918'));

    expect($permission->status())->toBe(CallPermissionStatus::Temporary)
        ->and($permission->expiresAt?->getTimestamp())->toBe(1745343479)
        ->and($permission->canRequestPermission())->toBeTrue()
        ->and($permission->canStartCall())->toBeFalse()
        ->and($permission->action('start_call')?->limits[0]->resetsAt?->getTimestamp())->toBe(1745622600)
        ->and($permission->action('send_call_permission_request')?->limits[1]->period)->toBe('P7D')
        ->and($graph->request(0)->getUri()->getPath())->toEndWith('/106540352242922/call_permissions')
        ->and($graph->request(0)->getUri()->getQuery())->toBe('user_wa_id=13057765456')
        ->and($graph->request(1)->getUri()->getQuery())->toBe('recipient=US.13491208655302741918')
        ->and($byBsuid->status())->toBe(CallPermissionStatus::NoPermission);
});

it('fakes call permissions', function (): void {
    $fake = new CallPermissionsFake;
    $before = $fake->retrieve('16505551234');
    $fake->grant(User::withPhone('+16505551234'), CallPermissionStatus::Permanent);

    expect($before->canStartCall())->toBeFalse()
        ->and($before->canRequestPermission())->toBeTrue()
        ->and($fake->retrieve('16505551234')->status())->toBe(CallPermissionStatus::Permanent)
        ->and($fake->retrieve('16505551234')->canStartCall())->toBeTrue();
});

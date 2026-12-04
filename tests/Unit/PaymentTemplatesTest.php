<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Commerce\DeliveryAddress;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Messages\Template;
use KeruStudio\WhatsAppCloudApi\Messages\Templates\TemplateButton;
use KeruStudio\WhatsAppCloudApi\Payments\Amount;
use KeruStudio\WhatsAppCloudApi\Payments\GoodsType;
use KeruStudio\WhatsAppCloudApi\Payments\ImporterAddress;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\PaymentGateway;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\PixDynamicCode;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\PixFlow;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\PixKeyType;
use KeruStudio\WhatsAppCloudApi\Payments\Order;
use KeruStudio\WhatsAppCloudApi\Payments\OrderDetails;
use KeruStudio\WhatsAppCloudApi\Payments\OrderItem;
use KeruStudio\WhatsAppCloudApi\Payments\PaymentRequest;
use KeruStudio\WhatsAppCloudApi\Payments\PaymentRequestType;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Body;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Button;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Footer;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Header;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateDefinition;

it('defines order details templates with Meta\'s display format', function (): void {
    $template = TemplateDefinition::utility('invoice', 'en_US')
        ->header(Header::text('Your order'))
        ->body(Body::text('Tap below to review and pay.'))
        ->footer(Footer::text('Lucky Shrub'))
        ->buttons(Button::orderDetails());

    expect($template->toArray())->toBe([
        'name' => 'invoice',
        'language' => 'en_US',
        'category' => 'UTILITY',
        'display_format' => 'ORDER_DETAILS',
        'components' => [
            ['type' => 'HEADER', 'format' => 'TEXT', 'text' => 'Your order'],
            ['type' => 'BODY', 'text' => 'Tap below to review and pay.'],
            ['type' => 'FOOTER', 'text' => 'Lucky Shrub'],
            ['type' => 'BUTTONS', 'buttons' => [['type' => 'ORDER_DETAILS', 'text' => 'Review and Pay']]],
        ],
    ])
        ->and(TemplateDefinition::marketing('back_in_stock', 'en_US')->body(Body::text('Back in stock!'))->buttons(Button::orderDetails('Buy now'), Button::quickReply('Stop'))->toArray()['components'][1])
        ->toBe(['type' => 'BUTTONS', 'buttons' => [['type' => 'ORDER_DETAILS', 'text' => 'Buy now'], ['type' => 'QUICK_REPLY', 'text' => 'Stop']]])
        ->and(TemplateDefinition::utility('plain', 'en')->body(Body::text('Hi'))->toArray())->not->toHaveKey('display_format');
});

it('defines Meta\'s Brazilian payment request template', function (): void {
    $buttons = TemplateDefinition::utility('payment_request', 'pt_BR')
        ->body(Body::text('Body Text'))
        ->buttons(
            Button::paymentRequest(PaymentRequestType::Boleto, '03399026944140000002628346101018898510000008848'),
            Button::paymentRequest(PaymentRequestType::Pix, '00020101021226700014br.gov.bcb.pix2548pix.example.com...'),
            Button::paymentRequest(PaymentRequestType::PaymentLink, 'https://my-payment-link-url'),
        )
        ->toArray()['components'][1]['buttons'];

    expect($buttons)->toBe([
        ['type' => 'PAYMENT_REQUEST', 'text' => 'Copy Boleto code', 'payment_setting' => ['type' => 'boleto', 'boleto' => ['digitable_line' => '03399026944140000002628346101018898510000008848']]],
        ['type' => 'PAYMENT_REQUEST', 'text' => 'Copy Pix code', 'payment_setting' => ['type' => 'pix_dynamic_code', 'pix_dynamic_code' => ['code' => '00020101021226700014br.gov.bcb.pix2548pix.example.com...']]],
        ['type' => 'PAYMENT_REQUEST', 'text' => 'Open payment link', 'payment_setting' => ['type' => 'payment_link', 'payment_link' => ['uri' => 'https://my-payment-link-url']]],
    ])
        ->and(Button::paymentRequest(PaymentRequestType::Card)->toArray())->toBe(['type' => 'PAYMENT_REQUEST', 'text' => 'Review payment', 'payment_setting' => ['type' => 'offsite_card_pay']]);
});

it('enforces payment template button rules', function (Closure $build, string $message): void {
    expect($build)->toThrow(InvalidRequest::class, $message);
})->with([
    'missing example' => [fn (): Button => Button::paymentRequest(PaymentRequestType::Pix), 'needs an example code'],
    'four buttons with a payment request' => [fn (): TemplateDefinition => TemplateDefinition::utility('a', 'pt_BR')->body(Body::text('Pay'))->buttons(
        Button::paymentRequest(PaymentRequestType::Card),
        Button::quickReply('A'),
        Button::quickReply('B'),
        Button::quickReply('C'),
    ), 'at most 3'],
    'two order details buttons' => [fn (): TemplateDefinition => TemplateDefinition::marketing('a', 'en')->body(Body::text('Buy'))->buttons(Button::orderDetails('Buy now'), Button::orderDetails('Buy now')), 'at most 1 order details'],
]);

it('sends order details and checkout templates', function (): void {
    $item = new OrderItem('Blue Elf Aloe', Amount::of(200000), saleAmount: Amount::of(150000), countryOfOrigin: 'India', importerName: 'Lucky Shrub Imports and Exports',
        importerAddress: new ImporterAddress('One BKC', 'Mumbai', 'MH', '400051', addressLine2: 'Bandra Kurla Complex'));
    $details = OrderDetails::india('order-1', GoodsType::Physical, PaymentGateway::razorpay('prod-razor-pay-config-05'))
        ->shipping(new DeliveryAddress(name: 'Nidhi Tripathi', phoneNumber: '919000090000', pinCode: '400051', address: 'Bandra Kurla Complex', city: 'Mumbai', state: 'Maharastra'))
        ->order(Order::of($item));

    $button = Template::to('919000090000')->name('item_back_in_stock_v1', 'en_US')->button(TemplateButton::orderDetails($details))->toArray()['template']['components'][0];

    expect($button['sub_type'])->toBe('order_details')
        ->and($button['index'])->toBe('0')
        ->and($button['parameters'][0]['type'])->toBe('action')
        ->and($button['parameters'][0]['action']['order_details'])->toBe($details->toArray())
        ->and($details->toArray()['shipping_info'])->toBe(['country' => 'IN', 'addresses' => [[
            'name' => 'Nidhi Tripathi',
            'phone_number' => '919000090000',
            'in_pin_code' => '400051',
            'address' => 'Bandra Kurla Complex',
            'city' => 'Mumbai',
            'state' => 'Maharastra',
        ]]])
        ->and(OrderDetails::india('order-2', GoodsType::Physical, PaymentGateway::payu('c'))->shipping()->order(Order::of($item))->toArray()['shipping_info'])->toBe(['country' => 'IN', 'addresses' => []])
        ->and(fn (): OrderDetails => OrderDetails::brazil('r', GoodsType::Physical)->shipping())->toThrow(InvalidMessage::class, 'only for orders in India');
});

it('sends payment requests as Meta documents them', function (): void {
    expect(TemplateButton::paymentRequest(0, PaymentRequest::boleto('03399026944140000002628346101018898510000008848'))->toArray())->toBe([
        'type' => 'button',
        'sub_type' => 'payment_request',
        'index' => '0',
        'parameters' => [['type' => 'action', 'action' => ['payment_request' => [
            'payment_setting' => ['type' => 'boleto', 'boleto' => ['digitable_line' => '03399026944140000002628346101018898510000008848']],
        ]]]],
    ])
        ->and(PaymentRequest::pix('00020101021226700014br.gov.bcb.pix2548pix.example.com...', PixFlow::AppSwitch)->toArray())->toBe([
            'payment_setting' => ['type' => 'pix_dynamic_code', 'pix_dynamic_code' => ['code' => '00020101021226700014br.gov.bcb.pix2548pix.example.com...', 'flow_type' => 'APPSWITCH']],
        ])
        ->and(PaymentRequest::card('4242', Amount::of(1000), 'cred_abc123')->toArray())->toBe([
            'currency' => 'BRL',
            'total_amount' => ['value' => 1000, 'offset' => 100],
            'payment_setting' => ['type' => 'offsite_card_pay', 'offsite_card_pay' => ['last_four_digits' => '4242', 'credential_id' => 'cred_abc123']],
        ])
        ->and(PaymentRequest::link('https://my-payment-link-url.example')->toArray()['payment_setting'])->toBe(['type' => 'payment_link', 'payment_link' => ['uri' => 'https://my-payment-link-url.example']])
        ->and(fn (): PaymentRequest => PaymentRequest::card('42', Amount::of(1)))->toThrow(InvalidMessage::class, 'four digits');
});

it('offers Pix with redirect on order details', function (): void {
    $setting = OrderDetails::brazil('r', GoodsType::Digital, new PixDynamicCode('000201', 'Account holder name', '39580525000189', PixKeyType::Cnpj, PixFlow::AppSwitch))
        ->total(Amount::of(50000))
        ->toArray()['payment_settings'][0]['pix_dynamic_code'];

    expect($setting)->toBe(['code' => '000201', 'merchant_name' => 'Account holder name', 'key' => '39580525000189', 'key_type' => 'CNPJ', 'flow_type' => 'APPSWITCH']);
});

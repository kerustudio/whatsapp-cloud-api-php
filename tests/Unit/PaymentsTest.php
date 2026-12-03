<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\OrderDetailsMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\OrderStatusMessage;
use KeruStudio\WhatsAppCloudApi\Payments\Amount;
use KeruStudio\WhatsAppCloudApi\Payments\Beneficiary;
use KeruStudio\WhatsAppCloudApi\Payments\Charge;
use KeruStudio\WhatsAppCloudApi\Payments\Discount;
use KeruStudio\WhatsAppCloudApi\Payments\GoodsType;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\Boleto;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\OffsiteCardPay;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\PaymentGateway;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\PaymentLink;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\PaymentOption;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\PixDynamicCode;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\PixKeyType;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\UpiApp;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\UpiIntent;
use KeruStudio\WhatsAppCloudApi\Payments\Order;
use KeruStudio\WhatsAppCloudApi\Payments\OrderDetails;
use KeruStudio\WhatsAppCloudApi\Payments\OrderItem;
use KeruStudio\WhatsAppCloudApi\Payments\OrderStatus;
use KeruStudio\WhatsAppCloudApi\Payments\PaymentStatus;

function breadOrder(): Order
{
    return Order::of(new OrderItem('Product name, for example bread', Amount::of(10000), 2, retailerId: '1234567', saleAmount: Amount::of(9000)))
        ->catalog('the-catalog_id')
        ->expiresAt(new DateTimeImmutable('@1767225600'), 'cancellation-explanation')
        ->tax(new Charge(Amount::of(1000), 'optional_text'))
        ->shipping(new Charge(Amount::of(1000), 'optional_text'))
        ->discount(new Discount(Amount::of(1000), 'optional_text', 'optional_text'));
}

it('works out the subtotal and total the way Meta checks them', function (): void {
    $order = breadOrder();

    expect($order->subtotal()->value)->toBe(18000)
        ->and($order->total()->value)->toBe(19000)
        ->and(Amount::from(['value' => 21000, 'offset' => 100])?->value)->toBe(21000)
        ->and(Amount::from(['value' => 2100, 'offset' => 10])?->value)->toBe(21000);
});

it('sends an Indian payment gateway order as Meta documents it', function (): void {
    $details = OrderDetails::india('reference-id-value', GoodsType::Digital, PaymentGateway::billdesk('payment-config-id', 'additional_info1-value', 'additional_info2-value'))
        ->order(breadOrder());

    $interactive = OrderDetailsMessage::to('919876543210')
        ->image('https://example.com/bread.png')
        ->body('your-text-body-content')
        ->footer('your-text-footer-content')
        ->details($details)
        ->toArray()['interactive'];

    expect($interactive['type'])->toBe('order_details')
        ->and($interactive['header'])->toBe(['type' => 'image', 'image' => ['link' => 'https://example.com/bread.png']])
        ->and($interactive['footer'])->toBe(['text' => 'your-text-footer-content'])
        ->and($interactive['action'])->toBe([
            'name' => 'review_and_pay',
            'parameters' => [
                'reference_id' => 'reference-id-value',
                'type' => 'digital-goods',
                'payment_settings' => [[
                    'type' => 'payment_gateway',
                    'payment_gateway' => [
                        'type' => 'billdesk',
                        'configuration_name' => 'payment-config-id',
                        'billdesk' => ['additional_info1' => 'additional_info1-value', 'additional_info2' => 'additional_info2-value'],
                    ],
                ]],
                'currency' => 'INR',
                'total_amount' => ['value' => 19000, 'offset' => 100],
                'order' => [
                    'status' => 'pending',
                    'catalog_id' => 'the-catalog_id',
                    'expiration' => ['timestamp' => '1767225600', 'description' => 'cancellation-explanation'],
                    'items' => [[
                        'retailer_id' => '1234567',
                        'name' => 'Product name, for example bread',
                        'amount' => ['value' => 10000, 'offset' => 100],
                        'quantity' => 2,
                        'sale_amount' => ['value' => 9000, 'offset' => 100],
                    ]],
                    'subtotal' => ['value' => 18000, 'offset' => 100],
                    'tax' => ['value' => 1000, 'offset' => 100, 'description' => 'optional_text'],
                    'shipping' => ['value' => 1000, 'offset' => 100, 'description' => 'optional_text'],
                    'discount' => ['value' => 1000, 'offset' => 100, 'description' => 'optional_text', 'discount_program_name' => 'optional_text'],
                ],
            ],
        ]);
});

it('writes each Indian payment method where Meta expects it', function (): void {
    $parameters = fn (OrderDetails $details): array => array_diff_key($details->toArray(), array_flip(['reference_id', 'type', 'currency', 'total_amount', 'order']));
    $order = breadOrder();

    expect($parameters(OrderDetails::india('r1', GoodsType::Digital, PaymentGateway::razorpay('cfg', ['key1' => 'value1'], 'receipt-value')->preferApp(UpiApp::GooglePay)->only(PaymentOption::Web))->order($order)))->toBe([
        'payment_settings' => [[
            'type' => 'payment_gateway',
            'payment_gateway' => [
                'type' => 'razorpay',
                'configuration_name' => 'cfg',
                'razorpay' => ['notes' => ['key1' => 'value1'], 'receipt' => 'receipt-value'],
                'preferred_payment_methods' => [['method' => 'gpay']],
                'enabled_payment_options' => ['web'],
            ],
        ]],
    ])
        ->and($parameters(OrderDetails::india('r2', GoodsType::Digital, PaymentGateway::payu('cfg', 'a', 'b'))->order($order))['payment_settings'][0]['payment_gateway']['payu'])->toBe(['udf1' => 'a', 'udf2' => 'b'])
        ->and($parameters(OrderDetails::india('r3', GoodsType::Digital, PaymentGateway::zaakpay('cfg'))->order($order))['payment_settings'][0]['payment_gateway'])->toBe(['type' => 'zaakpay', 'configuration_name' => 'cfg'])
        ->and($parameters(OrderDetails::india('r4', GoodsType::Digital, (new UpiIntent('unique-payment-config-id'))->preferApp(UpiApp::PhonePe))->order($order)))->toBe([
            'payment_type' => 'upi',
            'payment_configuration' => 'unique-payment-config-id',
            'preferred_payment_methods' => [['method' => 'phonepe']],
        ])
        ->and($parameters(OrderDetails::india('r5', GoodsType::Digital, new PaymentLink('https://the-payment-link.example'))->order($order)))->toBe([
            'payment_type' => 'upi',
            'payment_settings' => [['type' => 'payment_link', 'payment_link' => ['uri' => 'https://the-payment-link.example']]],
        ]);
});

it('lists beneficiaries and imported items for physical goods in India', function (): void {
    $item = new OrderItem('Saree', Amount::of(250000), imageUrl: 'https://example.com/saree.jpg', countryOfOrigin: 'India', importerName: 'Acme', importerAddress: '1 Road, Mumbai');
    $details = OrderDetails::india('SAR-1', GoodsType::Physical, new UpiIntent('cfg'))
        ->beneficiary(new Beneficiary('Asha', 'Wing A, Cello Triumph', 'Mumbai', 'Maharashtra', '400063', 'Goregaon'))
        ->order(Order::of($item)->quickPay())
        ->toArray();

    expect($details['beneficiaries'])->toBe([[
        'name' => 'Asha',
        'address_line1' => 'Wing A, Cello Triumph',
        'address_line2' => 'Goregaon',
        'city' => 'Mumbai',
        'state' => 'Maharashtra',
        'country' => 'India',
        'postal_code' => '400063',
    ]])
        ->and($details['order']['type'])->toBe('quick_pay')
        ->and($details['order']['items'][0])->toBe([
            'name' => 'Saree',
            'image' => ['link' => 'https://example.com/saree.jpg'],
            'amount' => ['value' => 250000, 'offset' => 100],
            'quantity' => 1,
            'country_of_origin' => 'India',
            'importer_name' => 'Acme',
            'importer_address' => '1 Road, Mumbai',
        ])
        ->and($details['order']['tax'])->toBe(['value' => 0, 'offset' => 100]);
});

it('sends Meta\'s simplified Brazilian order details', function (): void {
    expect(OrderDetailsMessage::to('5511987654321')->body('Your message content')
        ->details(OrderDetails::brazil('unique-reference-id', GoodsType::Digital, new PaymentLink('https://my-payment-link-url.example'))->total(Amount::of(50000)))
        ->toArray()['interactive'])->toBe([
            'type' => 'order_details',
            'body' => ['text' => 'Your message content'],
            'action' => [
                'name' => 'review_and_pay',
                'parameters' => [
                    'reference_id' => 'unique-reference-id',
                    'type' => 'digital-goods',
                    'payment_type' => 'br',
                    'payment_settings' => [['type' => 'payment_link', 'payment_link' => ['uri' => 'https://my-payment-link-url.example']]],
                    'currency' => 'BRL',
                    'total_amount' => ['value' => 50000, 'offset' => 100],
                ],
            ],
        ]);
});

it('writes each Brazilian payment setting as Meta documents it', function (): void {
    $setting = fn (object $method): array => OrderDetails::brazil('r', GoodsType::Digital, $method)->total(Amount::of(1))->toArray()['payment_settings'][0];

    expect($setting(new PixDynamicCode('00020101021226700014br.gov.bcb.pix', 'Account holder name', '39580525000189', PixKeyType::Cnpj)))->toBe([
        'type' => 'pix_dynamic_code',
        'pix_dynamic_code' => ['code' => '00020101021226700014br.gov.bcb.pix', 'merchant_name' => 'Account holder name', 'key' => '39580525000189', 'key_type' => 'CNPJ'],
    ])
        ->and($setting(new Boleto('03399026944140000002628346101018898510000008848')))->toBe(['type' => 'boleto', 'boleto' => ['digitable_line' => '03399026944140000002628346101018898510000008848']])
        ->and($setting(new OffsiteCardPay('5235', '1234567')))->toBe(['type' => 'offsite_card_pay', 'offsite_card_pay' => ['last_four_digits' => '5235', 'credential_id' => '1234567']])
        ->and(OrderDetails::brazil('r', GoodsType::Digital)->total(Amount::of(1))->toArray())->not->toHaveKey('payment_settings');
});

it('enforces order details rules', function (Closure $build, string $message): void {
    expect($build)->toThrow(InvalidMessage::class, $message);
})->with([
    'reference characters' => [fn (): OrderDetails => OrderDetails::india('order 1', GoodsType::Digital, new UpiIntent('c')), 'English letters'],
    'Indian reference length' => [fn (): OrderDetails => OrderDetails::india(str_repeat('a', 36), GoodsType::Digital, new UpiIntent('c')), 'at most 35'],
    'Brazilian method in India' => [fn (): OrderDetails => OrderDetails::india('r', GoodsType::Digital, new Boleto('1')), 'not offered in India'],
    'Indian method in Brazil' => [fn (): OrderDetails => OrderDetails::brazil('r', GoodsType::Digital, new UpiIntent('c')), 'not offered in Brazil'],
    'total in India' => [fn (): OrderDetails => OrderDetails::india('r', GoodsType::Digital, new UpiIntent('c'))->total(Amount::of(1)), 'only offered in Brazil'],
    'no order or total' => [fn (): array => OrderDetails::brazil('r', GoodsType::Digital)->toArray(), 'needs an order'],
    'total and order' => [fn (): OrderDetails => OrderDetails::brazil('r', GoodsType::Digital)->total(Amount::of(1))->order(breadOrder()), 'only a total'],
    'beneficiary in Brazil' => [fn (): OrderDetails => OrderDetails::brazil('r', GoodsType::Physical)->beneficiary(new Beneficiary('A', 'B', 'C', 'D', '400063')), 'only for orders in India'],
    'Brazilian item without retailer ID' => [fn (): array => OrderDetails::brazil('r', GoodsType::Digital)->order(Order::of(new OrderItem('Bread', Amount::of(1))))->toArray(), 'needs a retailer ID'],
    'Indian item without catalog or importer' => [fn (): array => OrderDetails::india('r', GoodsType::Digital, new UpiIntent('c'))->order(Order::of(new OrderItem('Bread', Amount::of(1), retailerId: 'x')))->toArray(), 'importer'],
    'image with catalog' => [fn (): array => OrderDetails::india('r', GoodsType::Digital, new UpiIntent('c'))->order(Order::of(new OrderItem('Bread', Amount::of(1), imageUrl: 'https://example.com/b.png'))->catalog('c'))->toArray(), 'own image'],
    'quick pay in Brazil' => [fn (): array => OrderDetails::brazil('r', GoodsType::Digital)->order(breadOrder()->quickPay())->toArray(), 'quick pay'],
    'image on a simplified order' => [fn (): array => OrderDetailsMessage::to('5511987654321')->image('https://example.com/a.png')->body('Pay')->details(OrderDetails::brazil('r', GoodsType::Digital)->total(Amount::of(1)))->toArray(), "isn't shown"],
    'no details' => [fn (): array => OrderDetailsMessage::to('5511987654321')->body('Pay')->toArray(), 'order details'],
    'discount over total' => [fn (): Amount => Order::of(new OrderItem('Bread', Amount::of(100)))->discount(new Discount(Amount::of(200)))->total(), 'more than the order total'],
    'negative amount' => [fn (): Amount => Amount::of(-1), 'negative'],
    'zero quantity' => [fn (): OrderItem => new OrderItem('Bread', Amount::of(1), 0), 'positive'],
    'long item name' => [fn (): OrderItem => new OrderItem(str_repeat('a', 61), Amount::of(1)), 'at most 60'],
    'pin code' => [fn (): Beneficiary => new Beneficiary('A', 'B', 'C', 'D', '40006'), '6-digit'],
    'Razorpay notes' => [fn (): PaymentGateway => PaymentGateway::razorpay('c', array_fill_keys(range('a', 'p'), 'v')), 'between 0 and 15'],
    'PayU fields' => [fn (): PaymentGateway => PaymentGateway::payu('c', 'a', 'b', 'c', 'd', 'e'), 'between 0 and 4'],
    'card digits' => [fn (): OffsiteCardPay => new OffsiteCardPay('523', 'c'), 'four digits'],
]);

it('limits items with their own images to 10', function (): void {
    $item = new OrderItem('Bread', Amount::of(1), imageUrl: 'https://example.com/b.png', countryOfOrigin: 'India', importerName: 'A', importerAddress: 'B');
    $order = Order::of($item, ...array_fill(0, 10, $item));

    expect(fn (): array => OrderDetails::india('r', GoodsType::Digital, new UpiIntent('c'))->order($order)->toArray())->toThrow(InvalidMessage::class, 'between 0 and 10');
});

it('updates orders as Meta documents', function (): void {
    $india = OrderStatusMessage::to('919876543210')->body('your-text-body-content')->reference('reference-id-value')->status(OrderStatus::Canceled, 'optional-text');
    $brazil = OrderStatusMessage::to('5511987654321')->body('your-mandatory-text-body-content')->footer('your-optional-text-footer-content')
        ->reference('unique-reference-id')->status(OrderStatus::Processing)->payment(PaymentStatus::Captured, new DateTimeImmutable('@1722445231'));

    expect($india->toArray()['interactive'])->toBe([
        'type' => 'order_status',
        'body' => ['text' => 'your-text-body-content'],
        'action' => ['name' => 'review_order', 'parameters' => ['reference_id' => 'reference-id-value', 'order' => ['status' => 'canceled', 'description' => 'optional-text']]],
    ])
        ->and($brazil->toArray()['interactive'])->toBe([
            'type' => 'order_status',
            'body' => ['text' => 'your-mandatory-text-body-content'],
            'footer' => ['text' => 'your-optional-text-footer-content'],
            'action' => ['name' => 'review_order', 'parameters' => [
                'reference_id' => 'unique-reference-id',
                'order' => ['status' => 'processing'],
                'payment' => ['status' => 'captured', 'timestamp' => 1722445231],
            ]],
        ])
        ->and(OrderStatusMessage::to('5511987654321')->body('Paid')->reference('r')->payment(PaymentStatus::Captured)->toArray()['interactive']['action']['parameters'])
        ->toBe(['reference_id' => 'r', 'payment' => ['status' => 'captured']])
        ->and(fn (): array => OrderStatusMessage::to('5511987654321')->body('Paid')->toArray())->toThrow(InvalidMessage::class, 'reference ID');
});

it('knows which order status moves Meta allows', function (OrderStatus $from, OrderStatus $to, bool $allowed): void {
    expect($from->canBecome($to))->toBe($allowed);
})->with([
    [OrderStatus::Pending, OrderStatus::Shipped, true],
    [OrderStatus::Pending, OrderStatus::Canceled, true],
    [OrderStatus::Processing, OrderStatus::PartiallyShipped, true],
    [OrderStatus::Shipped, OrderStatus::Processing, true],
    [OrderStatus::Shipped, OrderStatus::Completed, true],
    [OrderStatus::Processing, OrderStatus::Pending, false],
    [OrderStatus::Completed, OrderStatus::Shipped, false],
    [OrderStatus::Canceled, OrderStatus::Processing, false],
]);

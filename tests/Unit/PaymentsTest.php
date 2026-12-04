<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\OrderDetailsMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\OrderStatusMessage;
use KeruStudio\WhatsAppCloudApi\Payments\Amount;
use KeruStudio\WhatsAppCloudApi\Payments\Beneficiary;
use KeruStudio\WhatsAppCloudApi\Payments\Charge;
use KeruStudio\WhatsAppCloudApi\Payments\Discount;
use KeruStudio\WhatsAppCloudApi\Payments\GatewayProvider;
use KeruStudio\WhatsAppCloudApi\Payments\GoodsType;
use KeruStudio\WhatsAppCloudApi\Payments\ImporterAddress;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\Boleto;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\OffsiteCardPay;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\PaymentGateway;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\PaymentLink;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\PaymentOption;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\PixDynamicCode;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\PixKeyType;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\UpiApp;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\UpiIntent;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\UpiIntentLink;
use KeruStudio\WhatsAppCloudApi\Payments\Order;
use KeruStudio\WhatsAppCloudApi\Payments\OrderDetails;
use KeruStudio\WhatsAppCloudApi\Payments\OrderItem;
use KeruStudio\WhatsAppCloudApi\Payments\OrderStatus;
use KeruStudio\WhatsAppCloudApi\Payments\PaymentStatus;
use KeruStudio\WhatsAppCloudApi\Payments\RefundSpeed;
use KeruStudio\WhatsAppCloudApi\Responses\Payments\PaymentConfiguration;
use KeruStudio\WhatsAppCloudApi\Responses\Payments\PaymentInfo;
use KeruStudio\WhatsAppCloudApi\Responses\Payments\RefundInfo;
use KeruStudio\WhatsAppCloudApi\Routing\Filter;
use KeruStudio\WhatsAppCloudApi\Testing\PaymentConfigurationsFake;
use KeruStudio\WhatsAppCloudApi\Testing\PaymentsFake;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\PaymentMethodReply;
use KeruStudio\WhatsAppCloudApi\Webhooks\Payments\PaymentConfigurationUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Statuses\PaymentUpdate;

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
        ->and($parameters(OrderDetails::india('r6', GoodsType::Digital, new UpiIntentLink('upi://pay?pa=merchant_vpa&pn=merchant%20Name&mc=mc_code&purpose=purpose_code&tr=transaction_record'))->order($order)))->toBe([
            'payment_settings' => [['type' => 'upi_intent_link', 'upi_intent_link' => ['link' => 'upi://pay?pa=merchant_vpa&pn=merchant%20Name&mc=mc_code&purpose=purpose_code&tr=transaction_record']]],
        ])
        ->and($parameters(OrderDetails::india('r5', GoodsType::Digital, new PaymentLink('https://the-payment-link.example'))->order($order)))->toBe([
            'payment_type' => 'upi',
            'payment_settings' => [['type' => 'payment_link', 'payment_link' => ['uri' => 'https://the-payment-link.example']]],
        ]);
});

it('lists beneficiaries and imported items for physical goods in India', function (): void {
    $item = new OrderItem('Saree', Amount::of(250000), imageUrl: 'https://example.com/saree.jpg', countryOfOrigin: 'India', importerName: 'Acme', importerAddress: new ImporterAddress('B8/733 nand nagri', 'East Delhi', 'DL', '110093', addressLine2: 'police station'));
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
            'importer_address' => [
                'address_line1' => 'B8/733 nand nagri',
                'address_line2' => 'police station',
                'city' => 'East Delhi',
                'zone_code' => 'DL',
                'postal_code' => '110093',
                'country_code' => 'IN',
            ],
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
    'UPI intent link' => [fn (): UpiIntentLink => new UpiIntentLink('https://pay.example.com'), 'upi://pay'],
    'importer country' => [fn (): ImporterAddress => new ImporterAddress('B', 'C', 'DL', '110093', 'India'), 'two-letter'],
    'card digits' => [fn (): OffsiteCardPay => new OffsiteCardPay('523', 'c'), 'four digits'],
]);

it('limits items with their own images to 10', function (): void {
    $item = new OrderItem('Bread', Amount::of(1), imageUrl: 'https://example.com/b.png', countryOfOrigin: 'India', importerName: 'A', importerAddress: new ImporterAddress('B', 'C', 'DL', '110093'));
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

it('reads payment webhooks apart from message statuses', function (): void {
    $notification = parsedWebhook('payment-status');
    $update = $notification->payments()[0];
    $transaction = $update->payment->successfulTransaction();

    expect($notification->statuses())->toBe([])
        ->and($notification->updates())->toBe([$update])
        ->and($update)->toBeInstanceOf(PaymentUpdate::class)
        ->and($update->id)->toBe('gBGGFlB5YjhvAgnhuF1qIUvCo7A')
        ->and($update->user?->phone)->toBe('16505551234')
        ->and($update->at?->getTimestamp())->toBe(1767171660)
        ->and($update->payment->isCaptured())->toBeTrue()
        ->and($update->payment->referenceId)->toBe('BM345A-12')
        ->and($update->payment->amount?->value)->toBe(21000)
        ->and($update->payment->gatewayFields)->toBe(['receipt' => 'receipt-value', 'notes' => ['key1' => 'value1', 'key2' => 'value2']])
        ->and($transaction?->gateway)->toBe('razorpay')
        ->and($transaction?->gatewayPaymentId)->toBe('pay_P1x2')
        ->and($transaction?->method)->toBe('upi')
        ->and($update->payment->allRefunds()[0]->isSuccessful())->toBeTrue()
        ->and($update->payment->allRefunds()[0]->speed)->toBe('instant')
        ->and(Filter::payment('BM345A-12')->match($update))->toBe([])
        ->and(Filter::payment('other')->match($update))->toBeNull()
        ->and(Filter::status()->match($update))->toBeNull();
});

it('reads one-click card payment confirmations', function (): void {
    $reply = firstMessage('interactive-payment-method');

    expect($reply)->toBeInstanceOf(PaymentMethodReply::class)
        ->and($reply->paymentMethod)->toBe(PaymentMethodReply::OFFSITE_CARD_PAY)
        ->and($reply->referenceId)->toBe('pix_test_webhook')
        ->and($reply->credentialId)->toBe('1234567')
        ->and($reply->lastFourDigits)->toBe('5235')
        ->and($reply->confirmedAt?->getTimestamp())->toBe(1726170122);
});

it('looks up and refunds payments', function (): void {
    [$client, $graph] = fakeGraph([
        graphJson(['payments' => [[
            'reference_id' => 'BM345A-12',
            'status' => 'captured',
            'currency' => 'INR',
            'amount' => ['value' => 21000, 'offset' => 100],
            'transactions' => [
                ['id' => 'order_1', 'pg_transaction_id' => 'pay_0', 'type' => 'payu', 'status' => 'failed', 'error' => ['code' => 'E1', 'reason' => 'Declined']],
                ['id' => 'order_1', 'pg_transaction_id' => 'pay_1', 'type' => 'payu', 'status' => 'success', 'method' => ['type' => 'card'],
                    'refunds' => [['id' => 'rfnd_1', 'amount' => ['value' => 100, 'offset' => 100], 'speed_processed' => 'normal', 'status' => 'pending']]],
            ],
            'udf1' => 'udf1-value',
        ]]]),
        graphJson(['id' => 'refund-id', 'status' => 'pending', 'speed_processed' => 'normal']),
        graphJson(['payments' => []]),
    ]);

    $payment = $client->payments()->retrieve('main config', 'BM345A-12');
    $refund = $client->payments()->refund('main config', 'BM345A-12', Amount::of(100), RefundSpeed::Instant);

    expect($payment->status())->toBe(PaymentStatus::Captured)
        ->and($payment->transactions[0]->isFailed())->toBeTrue()
        ->and($payment->transactions[0]->errorReason)->toBe('Declined')
        ->and($payment->successfulTransaction()?->gatewayPaymentId)->toBe('pay_1')
        ->and($payment->allRefunds()[0]->id)->toBe('rfnd_1')
        ->and($payment->gatewayFields)->toBe(['udf1' => 'udf1-value'])
        ->and($graph->request(0)->getUri()->getPath())->toEndWith('/106540352242922/payments/main%20config/BM345A-12')
        ->and($refund->id)->toBe('refund-id')
        ->and($refund->status)->toBe(RefundInfo::PENDING)
        ->and($graph->request(1)->getUri()->getPath())->toEndWith('/106540352242922/payments_refund')
        ->and($graph->body(1))->toBe([
            'reference_id' => 'BM345A-12',
            'speed' => 'instant',
            'payment_config_id' => 'main config',
            'amount' => ['currency' => 'INR', 'value' => '100', 'offset' => '100'],
        ])
        ->and(fn (): PaymentInfo => $client->payments()->retrieve('main', 'missing'))->toThrow(UnexpectedResponse::class);
});

it('fakes payments', function (): void {
    $fake = new PaymentsFake;
    $fake->setPayment('main', new PaymentInfo('BM345A-12', 'captured', 'INR', Amount::of(21000), [], [], [], []));
    $refund = $fake->refund('main', 'BM345A-12', Amount::of(100));

    expect($fake->retrieve('main', 'BM345A-12')->isCaptured())->toBeTrue()
        ->and($fake->retrieve('main', 'other')->status())->toBe(PaymentStatus::Pending)
        ->and($refund->speed)->toBe('normal')
        ->and($fake->refunds()[0]['amount']->value)->toBe(100);
});

it('manages payment configurations as Meta documents', function (): void {
    $configuration = [
        'configuration_name' => 'test-payment-configuration',
        'merchant_category_code' => ['code' => '0000', 'description' => 'Test MCC Code'],
        'purpose_code' => ['code' => '00', 'description' => 'Test Purpose Code'],
        'status' => 'Active',
        'provider_mid' => 'test-payment-gateway-mid',
        'provider_name' => 'RazorPay',
        'created_timestamp' => 1720203204,
        'updated_timestamp' => 1721088316,
    ];
    [$client, $graph] = fakeGraph([
        graphJson(['data' => [['payment_configurations' => [$configuration]]]]),
        graphJson(['data' => [$configuration]]),
        graphJson(['oauth_url' => 'https://www.facebook.com/payment/onboarding/init/', 'expiration' => 1721687287, 'success' => true]),
        graphJson(['success' => true]),
        graphJson(['success' => true]),
        graphJson(['oauth_url' => 'https://www.facebook.com/payment/onboarding/init/', 'expiration' => 1721687287]),
        graphJson(['success' => true]),
    ]);
    $configurations = $client->paymentConfigurations();

    $listed = $configurations->list();
    $retrieved = $configurations->retrieve('test-payment-configuration');
    $link = $configurations->createForGateway('test-payment-configuration', GatewayProvider::Razorpay, '0000', '00', 'https://test-redirect-url.com');
    $configurations->createForUpiVpa('test-payment-configuration', 'test-upi-merchant-vpa@test', '0000', '00');
    $configurations->setDataEndpoint('test-payment-configuration', 'https://test-data-endpoint-url.com');
    $configurations->regenerateLink('test-payment-configuration', 'https://test-redirect-url.com');
    $configurations->delete('test-payment-configuration');

    expect($listed[0]->isActive())->toBeTrue()
        ->and($listed[0]->merchantCategoryDescription)->toBe('Test MCC Code')
        ->and($listed[0]->providerMerchantId)->toBe('test-payment-gateway-mid')
        ->and($retrieved?->purposeCode)->toBe('00')
        ->and($link->url)->toBe('https://www.facebook.com/payment/onboarding/init/')
        ->and($link->expiresAt?->getTimestamp())->toBe(1721687287)
        ->and($graph->request(0)->getUri()->getPath())->toEndWith('/102290129340398/payment_configurations')
        ->and($graph->request(1)->getUri()->getPath())->toEndWith('/102290129340398/payment_configuration/test-payment-configuration')
        ->and($graph->body(2))->toBe(['configuration_name' => 'test-payment-configuration', 'purpose_code' => '00', 'merchant_category_code' => '0000', 'provider_name' => 'razorpay', 'redirect_url' => 'https://test-redirect-url.com'])
        ->and($graph->body(3))->toBe(['configuration_name' => 'test-payment-configuration', 'purpose_code' => '00', 'merchant_category_code' => '0000', 'provider_name' => 'upi_vpa', 'merchant_vpa' => 'test-upi-merchant-vpa@test'])
        ->and($graph->request(4)->getUri()->getPath())->toEndWith('/102290129340398/payment_configuration/test-payment-configuration')
        ->and($graph->body(4))->toBe(['data_endpoint_url' => 'https://test-data-endpoint-url.com'])
        ->and($graph->request(5)->getUri()->getPath())->toEndWith('/102290129340398/generate_payment_configuration_oauth_link')
        ->and($graph->body(5))->toBe(['configuration_name' => 'test-payment-configuration', 'redirect_url' => 'https://test-redirect-url.com'])
        ->and($graph->request(6)->getMethod())->toBe('DELETE')
        ->and($graph->body(6))->toBe(['configuration_name' => 'test-payment-configuration']);
});

it('reads payment configuration webhooks, whichever way Meta writes the status', function (): void {
    $update = parsedWebhook('payment-configuration-update')->updates()[0];

    expect($update)->toBeInstanceOf(PaymentConfigurationUpdate::class)
        ->and($update->configuration->name)->toBe('test-payment-configuration')
        ->and($update->configuration->is(PaymentConfiguration::NEEDS_TESTING))->toBeTrue()
        ->and($update->configuration->isActive())->toBeFalse()
        ->and((new PaymentConfiguration('c', 'Needs_Connecting', null, null, null, null, null, null, null, null, null))->is(PaymentConfiguration::NEEDS_CONNECTING))->toBeTrue();
});

it('fakes payment configurations', function (): void {
    $fake = new PaymentConfigurationsFake;
    $link = $fake->createForGateway('main', GatewayProvider::PayU);
    $fake->createForUpiVpa('upi', 'shop@okbank');
    $before = $fake->retrieve('main')?->is(PaymentConfiguration::NEEDS_CONNECTING);
    $fake->activate('main');
    $fake->setDataEndpoint('main', 'https://example.com/checkout');
    $fake->delete('upi');

    expect($link->url)->toContain('main')
        ->and($before)->toBeTrue()
        ->and($fake->retrieve('main')?->isActive())->toBeTrue()
        ->and($fake->dataEndpoint('main'))->toBe('https://example.com/checkout')
        ->and($fake->list())->toHaveCount(1);
});

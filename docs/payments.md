# Payments

Users can pay orders without leaving WhatsApp in India (rupees) and Brazil (reais). You send
an order details message with what they owe and how to pay, then keep them updated with
order status messages.

- [Amounts](#amounts)
- [Building an order](#building-an-order)
- [India](#india)
- [Brazil](#brazil)
- [Sending the order](#sending-the-order)
- [Updating the order](#updating-the-order)
- [Payment updates and lookups in India](#payment-updates-and-lookups-in-india)
- [Payment templates](#payment-templates)
- [Payment configurations in India](#payment-configurations-in-india)

## Amounts

Money is an `Amount` in minor units: ₹12.34 or R$12.34 is `Amount::of(1234)`.

```php
use KeruStudio\WhatsAppCloudApi\Payments\Amount;

$price = Amount::of(49900);                       // 499.00
$total = $price->times(2)->plus(Amount::of(5000)); // 1,048.00
$price->equals(Amount::of(49900));                // true
```

## Building an order

An `Order` holds the items and the charges on them. Its subtotal and total are worked out
from the items, so they always add up the way Meta checks.

```php
use KeruStudio\WhatsAppCloudApi\Payments\Charge;
use KeruStudio\WhatsAppCloudApi\Payments\Discount;
use KeruStudio\WhatsAppCloudApi\Payments\Order;
use KeruStudio\WhatsAppCloudApi\Payments\OrderItem;

$order = Order::of(
    new OrderItem('Blue Elf Aloe', Amount::of(49900), quantity: 2, retailerId: 'aloe-blue-elf'),
    new OrderItem('Terracotta pot', Amount::of(29900), retailerId: 'pot-terracotta', saleAmount: Amount::of(24900)),
)
    ->catalog('1537035643838784')
    ->tax(new Charge(Amount::of(9900), 'GST included'))
    ->shipping(new Charge(Amount::of(5000), 'Standard delivery'))
    ->discount(new Discount(Amount::of(10000), 'Welcome offer'))
    ->expiresAt(new DateTimeImmutable('+1 day'), 'Pay within a day to keep your plants reserved');

$order->subtotal();   // 2 × 499.00 + 249.00 = 1,247.00
$order->total();      // subtotal + tax + shipping − discount
```

An item's `saleAmount` replaces its price. Tax is zero, which hides the tax line, until you
set it. `expiresAt()` must be at least 5 minutes ahead.

## India

Wrap the order in `OrderDetails::india()` with a reference ID, the kind of goods and how the
user pays. The reference ID is unique per message: add a sequence number, such as
`BM345A-12`, to send the same order again.

```php
use KeruStudio\WhatsAppCloudApi\Payments\GoodsType;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\PaymentGateway;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\UpiApp;
use KeruStudio\WhatsAppCloudApi\Payments\OrderDetails;

$details = OrderDetails::india('BM345A-12', GoodsType::Physical, PaymentGateway::razorpay('main-razorpay')->preferApp(UpiApp::GooglePay))
    ->order($order);
```

| Payment method | Pays through |
| --- | --- |
| `PaymentGateway::razorpay()`, `payu()`, `zaakpay()`, `billdesk()` | A gateway linked to a payment configuration. Gateway fields, such as Razorpay notes, come back in payment updates. `only(PaymentOption::Web)` limits the choices. |
| `new UpiIntentLink('upi://pay?pa=…')` | The UPI intent your gateway created for the order. Meta recommends it over `UpiIntent`. |
| `new UpiIntent('main-vpa')` | The UPI handle of a payment configuration. |
| `new PaymentLink('https://…')` | A gateway checkout page, on a domain Meta has enabled. |

Items not from a catalog must name their country of origin, importer name and importer
address (`ImporterAddress`). `quickPay()` shows only "Pay now". `beneficiary()` names who
receives shipped physical goods, and `shipping()` lists the addresses you know for the user.

## Brazil

`OrderDetails::brazil()` takes an order, or just a total:

```php
use KeruStudio\WhatsAppCloudApi\Payments\Methods\PixDynamicCode;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\PixFlow;
use KeruStudio\WhatsAppCloudApi\Payments\Methods\PixKeyType;

$details = OrderDetails::brazil('PED-981', GoodsType::Physical, new PixDynamicCode(
    code: '00020101021226700014br.gov.bcb.pix2548pix.example.com/qr/v3/at/7b6c',
    merchantName: 'Lucky Shrub',
    key: '39580525000189',
    keyType: PixKeyType::Cnpj,
    flow: PixFlow::AppSwitch,
))->order(Order::of(new OrderItem('Vaso de cerâmica', Amount::of(8990), retailerId: 'vaso-ceramica')));

$invoice = OrderDetails::brazil('PED-982', GoodsType::Digital)->total(Amount::of(15000));
```

| Payment method | Pays through |
| --- | --- |
| `new PixDynamicCode(...)` | A dynamic Pix code the user copies, or with `PixFlow::AppSwitch` pays in their bank app. |
| `new Boleto($digitableLine)` | A boleto whose line WhatsApp copies for the user. |
| `new PaymentLink('https://…')` | A checkout page. |
| `new OffsiteCardPay($lastFourDigits, $credentialId)` | A card you hold, which the user confirms. |

The payment method is optional in Brazil. Items need a retailer ID.

## Sending the order

```php
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\OrderDetailsMessage;

$whatsapp->messages()->send(
    OrderDetailsMessage::to('+919876543210')
        ->body('Your plants are ready. Review your order and pay below.')
        ->footer('Lucky Shrub')
        ->details($details),
);
```

Without `image()`, WhatsApp shows the first product's image, or the amount for an order
given only as a total.

## Updating the order

The order details page shows the latest status you send as an `OrderStatusMessage`:

```php
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\OrderStatusMessage;
use KeruStudio\WhatsAppCloudApi\Payments\OrderStatus;
use KeruStudio\WhatsAppCloudApi\Payments\PaymentStatus;

$whatsapp->messages()->send(
    OrderStatusMessage::to('+919876543210')
        ->body('Your plants are on their way!')
        ->reference('BM345A-12')
        ->status(OrderStatus::Shipped),
);

// Brazil: confirm a payment you received outside WhatsApp.
$whatsapp->messages()->send(
    OrderStatusMessage::to('+5511987654321')
        ->body('Pagamento recebido, obrigado!')
        ->reference('PED-981')
        ->status(OrderStatus::Processing)
        ->payment(PaymentStatus::Captured, new DateTimeImmutable()),
);
```

Statuses are `Pending`, `Processing`, `PartiallyShipped`, `Shipped`, `Completed` and
`Canceled`. `OrderStatus::canBecome()` says whether Meta allows a move: completed and
canceled orders stay put, and a paid order can't be canceled.

## Payment updates and lookups in India

When a gateway payment changes, a `PaymentUpdate` arrives. Look the payment up before
fulfilling the order:

```php
use KeruStudio\WhatsAppCloudApi\Routing\Filter;
use KeruStudio\WhatsAppCloudApi\Routing\Router;
use KeruStudio\WhatsAppCloudApi\Webhooks\Statuses\PaymentUpdate;

$router = Router::make()->on(Filter::payment(), function (PaymentUpdate $update) use ($whatsapp): void {
    $reference = $update->payment->referenceId ?? '';
    $payment = $whatsapp->payments()->retrieve('main-razorpay', $reference);

    if ($payment->isCaptured()) {
        // Fulfil the order. $payment->successfulTransaction() has the gateway's details.
    }
});
```

`Filter::payment('BM345A-12')` narrows to given orders. Refund some or all of a payment:

```php
use KeruStudio\WhatsAppCloudApi\Payments\RefundSpeed;

$refund = $whatsapp->payments()->refund('main-razorpay', 'BM345A-12', Amount::of(24900), RefundSpeed::Normal);
```

The refund's `status` is `pending`, `completed` or `failed`; `$payment->allRefunds()` lists
the refunds on a payment.

In Brazil, payments happen outside WhatsApp. A `PaymentMethodReply` arrives when a user
confirms a one-click card payment, with its `referenceId`, `credentialId` and
`lastFourDigits`.

## Payment templates

Outside a conversation, send an order in a template. Define the button with
`Button::orderDetails()`, then fill it in with the order details:

```php
use KeruStudio\WhatsAppCloudApi\Messages\Template;
use KeruStudio\WhatsAppCloudApi\Messages\Templates\Parameter;
use KeruStudio\WhatsAppCloudApi\Messages\Templates\TemplateButton;

$whatsapp->messages()->send(
    Template::to('+919876543210')
        ->name('order_ready_to_pay', 'en_US')
        ->header(Parameter::image('https://example.com/plants.jpg'))
        ->body(['Asha'])
        ->button(TemplateButton::orderDetails($details)),
);
```

In Brazil, a payment request button collects a Pix code, boleto, payment link or card
payment. Define it with `Button::paymentRequest()` and fill it in with a `PaymentRequest`:

```php
use KeruStudio\WhatsAppCloudApi\Payments\PaymentRequest;

$whatsapp->messages()->send(
    Template::to('+5511987654321')
        ->name('fatura_disponivel', 'pt_BR')
        ->body(['Ana', 'R$ 150,00'])
        ->button(TemplateButton::paymentRequest(0, PaymentRequest::pix('00020101021226700014br.gov.bcb.pix', total: Amount::of(15000)))),
);
```

WhatsApp keeps a payment request button active after its code or link expires, so track
expiry yourself.

## Payment configurations in India

Payment configurations link a gateway account or a UPI handle to your business account,
under the names order details use. They need the business account ID.

```php
use KeruStudio\WhatsAppCloudApi\Payments\GatewayProvider;

$link = $whatsapp->paymentConfigurations()->createForGateway('main-razorpay', GatewayProvider::Razorpay, redirectUrl: 'https://example.com/payments/connected');
// Send the merchant to $link->url to connect their gateway account.

$whatsapp->paymentConfigurations()->createForUpiVpa('main-vpa', 'shop@okbank');

foreach ($whatsapp->paymentConfigurations()->list() as $configuration) {
    echo "{$configuration->name}: {$configuration->status}\n";
}
```

`regenerateLink()` replaces an expired connection link, `setDataEndpoint()` sets the
endpoint checkout templates call, and `delete()` removes a configuration. Status changes
arrive as `PaymentConfigurationUpdate` webhooks. Meta refuses these calls until the
WhatsApp Payments terms are accepted (error 131005).

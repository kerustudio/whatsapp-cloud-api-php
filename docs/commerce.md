# Commerce

Show products from your Meta catalog, take orders and collect delivery addresses. For order
details and payments, see [Payments](payments.md). Call permissions are covered in
[Calling](calling.md#call-permissions).

- [Catalog and product messages](#catalog-and-product-messages)
- [Product templates](#product-templates)
- [Orders from the cart](#orders-from-the-cart)
- [Commerce settings](#commerce-settings)
- [Address messages](#address-messages)

Products are named by their retailer ID: the SKU, shown as "Content ID" in Commerce
Manager.

## Catalog and product messages

These messages can only be sent within a conversation the user started.

```php
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\Catalog;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\Product;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\ProductCarousel;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\ProductList;

// A "View catalog" button that opens your whole catalog.
$whatsapp->messages()->send(
    Catalog::to('+16505551234')
        ->body('Browse our plants and order in WhatsApp.')
        ->thumbnail('aloe-blue-elf'),
);

// One product the user can view and add to their cart.
$whatsapp->messages()->send(
    Product::to('+16505551234')->product('1537035643838784', 'aloe-blue-elf'),
);

// Up to 30 products in titled sections.
$whatsapp->messages()->send(
    ProductList::to('+16505551234')
        ->header('Easy-care plants')
        ->body('Our best sellers this week')
        ->catalog('1537035643838784')
        ->section('Succulents', 'aloe-blue-elf', 'echeveria-lola')
        ->section('Ferns', 'birds-nest-fern'),
);

// Two to ten products as scrolling cards.
$whatsapp->messages()->send(
    ProductCarousel::to('+16505551234')
        ->body('New this week')
        ->products('1537035643838784', 'aloe-blue-elf', 'echeveria-lola', 'birds-nest-fern'),
);
```

`Catalog` uses the catalog's first product as its image unless you pick one with
`thumbnail()`. A product list needs a text header, and section titles when it has more than
one section. Product carousels have no header, footer or buttons.

## Product templates

Outside a conversation, send products in templates. Define the product parts with
`Header::product()` and the buttons `Button::catalog()` ("View catalog"),
`Button::multiProduct()` ("View items") or `Button::singleProduct()` ("View"), and product
cards with `Card::product()`. Then choose the products when sending:

```php
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\ProductSection;
use KeruStudio\WhatsAppCloudApi\Messages\Template;
use KeruStudio\WhatsAppCloudApi\Messages\Templates\Parameter;
use KeruStudio\WhatsAppCloudApi\Messages\Templates\TemplateButton;
use KeruStudio\WhatsAppCloudApi\Messages\Templates\TemplateCard;

// Catalog template
$whatsapp->messages()->send(
    Template::to('+16505551234')
        ->name('spring_catalog', 'en_US')
        ->button(TemplateButton::catalog(thumbnailProductRetailerId: 'aloe-blue-elf')),
);

// Single-product template
$whatsapp->messages()->send(
    Template::to('+16505551234')
        ->name('back_in_stock', 'en_US')
        ->header(Parameter::product('1537035643838784', 'aloe-blue-elf')),
);

// Multi-product template: up to 10 sections and 30 products
$whatsapp->messages()->send(
    Template::to('+16505551234')
        ->name('weekly_picks', 'en_US')
        ->button(TemplateButton::multiProduct(0, 'aloe-blue-elf',
            new ProductSection('Succulents', 'aloe-blue-elf', 'echeveria-lola'),
            new ProductSection('Ferns', 'birds-nest-fern'),
        )),
);

// Product card carousel: one product per card
$whatsapp->messages()->send(
    Template::to('+16505551234')
        ->name('new_arrivals_products', 'en_US')
        ->cards(
            TemplateCard::product('1537035643838784', 'aloe-blue-elf'),
            TemplateCard::product('1537035643838784', 'birds-nest-fern'),
        ),
);
```

## Orders from the cart

When a user sends their cart, an `OrderMessage` arrives:

```php
use KeruStudio\WhatsAppCloudApi\Messages\Text;
use KeruStudio\WhatsAppCloudApi\Routing\Filter;
use KeruStudio\WhatsAppCloudApi\Routing\Router;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\OrderMessage;

$router = Router::make()->on(Filter::order(), function (OrderMessage $order) use ($whatsapp): void {
    foreach ($order->items as $item) {
        // $item['productRetailerId'], $item['quantity'], $item['itemPrice'], $item['currency']
    }

    $whatsapp->messages()->send(Text::to($order->chat())->body('Thanks! We are preparing your order.'));
});
```

`text` holds any note the user added. To ask them to pay, reply with an order details
message; see [Payments](payments.md).

## Commerce settings

Choose whether your number shows the cart and the catalog storefront:

```php
$settings = $whatsapp->commerceSettings()->retrieve();

$whatsapp->commerceSettings()->setCartEnabled(true);
$whatsapp->commerceSettings()->setCatalogVisible(true);
```

Hiding the catalog breaks catalog links and "View catalog" buttons you already sent.

## Address messages

Ask for a delivery address in a form. Address messages are for businesses in India and their
Indian customers.

```php
use KeruStudio\WhatsAppCloudApi\Commerce\DeliveryAddress;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\AddressMessage;

$whatsapp->messages()->send(
    AddressMessage::to('+919876543210')
        ->body('Thanks for your order! Where should we deliver it?')
        ->prefill(new DeliveryAddress(name: 'Asha', phoneNumber: '+919876543210'))
        ->savedAddress('home', new DeliveryAddress(
            name: 'Asha',
            phoneNumber: '+919876543210',
            pinCode: '400063',
            houseNumber: '12',
            address: 'Link Road',
            city: 'Mumbai',
            state: 'Maharashtra',
        )),
);
```

The address arrives as an `AddressReply`, with `address` (a `DeliveryAddress`), and
`savedAddressId` when the user picked a saved one. If something is wrong, send the form back
with the user's values and the problem marked; they can't submit until it's fixed:

```php
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\AddressReply;

$router = Router::make()->on(Filter::of(AddressReply::class), function (AddressReply $reply) use ($whatsapp): void {
    if ($reply->address->pinCode === '000000') {
        $whatsapp->messages()->send(
            AddressMessage::to($reply->chat())
                ->body('Please check your address.')
                ->prefill($reply->address)
                ->invalid('in_pin_code', 'We could not locate this pin code.'),
        );
    }
});
```

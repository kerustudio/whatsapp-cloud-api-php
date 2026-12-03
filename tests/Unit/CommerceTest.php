<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\Catalog;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\Product;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\ProductCarousel;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\ProductList;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\ProductSection;
use KeruStudio\WhatsAppCloudApi\Messages\Template;
use KeruStudio\WhatsAppCloudApi\Messages\Templates\Parameter;
use KeruStudio\WhatsAppCloudApi\Messages\Templates\TemplateButton;
use KeruStudio\WhatsAppCloudApi\Messages\Templates\TemplateCard;
use KeruStudio\WhatsAppCloudApi\Routing\Filter;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Body;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Button;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Card;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Footer;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Header;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateDefinition;
use KeruStudio\WhatsAppCloudApi\Testing\CommerceSettingsFake;

const HANDLE = '4::anBlZw==:ARa525ZJ1g0J';

/**
 * Product IDs `sku-1` to `sku-N`.
 *
 * @return list<string>
 */
function skus(int $count): array
{
    return array_map(static fn (int $i): string => "sku-{$i}", range(1, $count));
}

it('builds Meta\'s catalog message example', function (): void {
    $message = Catalog::to('+16505551234')
        ->body('Hello! Thanks for your interest. Ordering is easy. Just visit our catalog and add items to purchase.')
        ->thumbnail('2lc20305pt')
        ->footer('Best grocery deals on WhatsApp!');

    expect($message->toArray()['interactive'])->toBe([
        'type' => 'catalog_message',
        'body' => ['text' => 'Hello! Thanks for your interest. Ordering is easy. Just visit our catalog and add items to purchase.'],
        'footer' => ['text' => 'Best grocery deals on WhatsApp!'],
        'action' => ['name' => 'catalog_message', 'parameters' => ['thumbnail_product_retailer_id' => '2lc20305pt']],
    ])
        ->and(Catalog::to('16505551234')->body('Shop')->toArray()['interactive']['action'])->toBe(['name' => 'catalog_message']);
});

it('sends a single product, with or without body text', function (): void {
    expect(Product::to('16505551234')->product('194836987003835', 'ID_TEST_ITEM_1')->toArray()['interactive'])->toBe([
        'type' => 'product',
        'action' => ['catalog_id' => '194836987003835', 'product_retailer_id' => 'ID_TEST_ITEM_1'],
    ])
        ->and(Product::to('16505551234')->body('Back in stock')->footer('Order today')->product('1', 'a')->toArray()['interactive'])
        ->toMatchArray(['body' => ['text' => 'Back in stock'], 'footer' => ['text' => 'Order today']]);
});

it('builds product lists as Meta documents them', function (): void {
    $message = ProductList::to('16505551234')
        ->header('Massage oils')
        ->body('Our best sellers')
        ->footer('Free delivery in Kampala')
        ->catalog('194836987003835')
        ->section('Relaxing', 'lavender-100', 'chamomile-100')
        ->section('Warming', 'ginger-100');

    expect($message->toArray()['interactive'])->toBe([
        'type' => 'product_list',
        'header' => ['type' => 'text', 'text' => 'Massage oils'],
        'body' => ['text' => 'Our best sellers'],
        'footer' => ['text' => 'Free delivery in Kampala'],
        'action' => [
            'catalog_id' => '194836987003835',
            'sections' => [
                ['title' => 'Relaxing', 'product_items' => [['product_retailer_id' => 'lavender-100'], ['product_retailer_id' => 'chamomile-100']]],
                ['title' => 'Warming', 'product_items' => [['product_retailer_id' => 'ginger-100']]],
            ],
        ],
    ])
        ->and(ProductList::to('16505551234')->header('Oils')->body('Pick')->catalog('1')->section(null, 'a')->toArray()['interactive']['action']['sections'])
        ->toBe([['product_items' => [['product_retailer_id' => 'a']]]]);
});

it('builds product carousels with indexed cards from one catalog', function (): void {
    expect(ProductCarousel::to('16505551234')->body('Which option do you prefer?')->products('123456789', 'abc123xyz', 'def456')->toArray()['interactive'])->toBe([
        'type' => 'carousel',
        'body' => ['text' => 'Which option do you prefer?'],
        'action' => ['cards' => [
            ['card_index' => 0, 'type' => 'product', 'action' => ['product_retailer_id' => 'abc123xyz', 'catalog_id' => '123456789']],
            ['card_index' => 1, 'type' => 'product', 'action' => ['product_retailer_id' => 'def456', 'catalog_id' => '123456789']],
        ]],
    ]);
});

it('enforces Meta\'s product message rules', function (Closure $build, string $message): void {
    expect(fn () => $build()->toArray())->toThrow(InvalidMessage::class, $message);
})->with([
    'catalog without body' => [fn (): Catalog => Catalog::to('16505551234'), 'body'],
    'product without product' => [fn (): Product => Product::to('16505551234'), 'product'],
    'list without header' => [fn (): ProductList => ProductList::to('16505551234')->body('B')->catalog('1')->section(null, 'a'), 'header'],
    'list without catalog' => [fn (): ProductList => ProductList::to('16505551234')->header('H')->body('B')->section(null, 'a'), 'catalog'],
    'list without sections' => [fn (): ProductList => ProductList::to('16505551234')->header('H')->body('B')->catalog('1'), 'section'],
    'untitled sections' => [fn (): ProductList => ProductList::to('16505551234')->section('A', 'a')->section(null, 'b'), 'each need a title'],
    'too many products' => [fn (): ProductList => ProductList::to('16505551234')->section('A', ...skus(20))->section('B', ...skus(11)), 'between 1 and 30'],
    'long section title' => [fn (): ProductList => ProductList::to('16505551234')->section(str_repeat('a', 25), 'a'), 'section title'],
    'empty section' => [fn (): ProductList => ProductList::to('16505551234')->section('A'), 'at least one product'],
    'one carousel card' => [fn (): ProductCarousel => ProductCarousel::to('16505551234')->products('1', 'a'), 'between 2 and 10'],
    'eleven carousel cards' => [fn (): ProductCarousel => ProductCarousel::to('16505551234')->products('1', ...skus(11)), 'between 2 and 10'],
    'carousel without products' => [fn (): ProductCarousel => ProductCarousel::to('16505551234')->body('B'), 'products'],
]);

it('defines Meta\'s catalog template example', function (): void {
    $template = TemplateDefinition::marketing('intro_catalog_offer', 'en_US')
        ->body(Body::text('Now shop for your favorite products right here on WhatsApp! Get Rs {{1}} off on all orders above {{2}}Rs! Valid for your first {{3}} orders placed on WhatsApp!', ['100', '400', '3']))
        ->footer(Footer::text('Best grocery deals on WhatsApp!'))
        ->buttons(Button::catalog());

    expect($template->toArray()['components'])->toBe([
        ['type' => 'BODY', 'text' => 'Now shop for your favorite products right here on WhatsApp! Get Rs {{1}} off on all orders above {{2}}Rs! Valid for your first {{3}} orders placed on WhatsApp!', 'example' => ['body_text' => [['100', '400', '3']]]],
        ['type' => 'FOOTER', 'text' => 'Best grocery deals on WhatsApp!'],
        ['type' => 'BUTTONS', 'buttons' => [['type' => 'CATALOG', 'text' => 'View catalog']]],
    ]);
});

it('defines single- and multi-product templates', function (): void {
    $single = TemplateDefinition::marketing('abandoned_cart_offer', 'en_US')
        ->header(Header::product())
        ->body(Body::text('Use code {{code}} to get 10% off our newest succulent!', ['code' => '25OFF']))
        ->buttons(Button::singleProduct());

    $multi = TemplateDefinition::marketing('abandoned_cart', 'en_US')
        ->header(Header::text('Forget something, {{1}}?', ['Pablo']))
        ->body(Body::text('Use code {{1}} to get 10% off!', ['10OFF']))
        ->buttons(Button::multiProduct());

    expect($single->toArray())->toMatchArray(['parameter_format' => 'NAMED'])
        ->and($single->toArray()['components'][0])->toBe(['type' => 'HEADER', 'format' => 'PRODUCT'])
        ->and($single->toArray()['components'][2])->toBe(['type' => 'BUTTONS', 'buttons' => [['type' => 'SPM', 'text' => 'View']]])
        ->and($multi->toArray()['components'][2])->toBe(['type' => 'BUTTONS', 'buttons' => [['type' => 'MPM', 'text' => 'View items']]]);
});

it('defines media and product card carousel templates', function (): void {
    $media = TemplateDefinition::marketing('carousel_template_media_cards_v1', 'en_US')
        ->body(Body::text('Rare succulents for sale! {{1}}, add these unique plants to your collection.', ['Pablo']))
        ->carousel(
            Card::image(HANDLE)->body('Rare lighting ensures {{1}}', ['growth'])->buttons(Button::quickReply('Send more like this!'), Button::url('Shop', 'https://www.luckyshrub.com/rare-succulents/{{1}}', 'BUDDHA')),
            Card::image(HANDLE)->body('Water once a {{1}}', ['week'])->buttons(Button::quickReply('Send more like this!'), Button::url('Shop', 'https://www.luckyshrub.com/rare-succulents/{{1}}', 'MOON')),
        );

    $product = TemplateDefinition::marketing('carousel_template_product_cards_v1', 'en_US')
        ->body(Body::text('Rare succulents for sale!'))
        ->carousel(Card::product()->buttons(Button::singleProduct()), Card::product()->buttons(Button::singleProduct()));

    expect($media->toArray()['components'][1]['cards'][0])->toBe(['components' => [
        ['type' => 'HEADER', 'format' => 'IMAGE', 'example' => ['header_handle' => [HANDLE]]],
        ['type' => 'BODY', 'text' => 'Rare lighting ensures {{1}}', 'example' => ['body_text' => [['growth']]]],
        ['type' => 'BUTTONS', 'buttons' => [
            ['type' => 'QUICK_REPLY', 'text' => 'Send more like this!'],
            ['type' => 'URL', 'text' => 'Shop', 'url' => 'https://www.luckyshrub.com/rare-succulents/{{1}}', 'example' => ['BUDDHA']],
        ]],
    ]])
        ->and($product->toArray()['components'][1])->toBe(['type' => 'CAROUSEL', 'cards' => array_fill(0, 2, ['components' => [
            ['type' => 'HEADER', 'format' => 'PRODUCT'],
            ['type' => 'BUTTONS', 'buttons' => [['type' => 'SPM', 'text' => 'View']]],
        ]])]);
});

it('enforces Meta\'s product template rules', function (Closure $build, string $message): void {
    expect(fn () => $build()->toArray())->toThrow(InvalidRequest::class, $message);
})->with([
    'product header without view button' => [fn (): TemplateDefinition => TemplateDefinition::marketing('a', 'en')->header(Header::product())->body(Body::text('Hi')), 'pairs Header::product()'],
    'view button without product header' => [fn (): TemplateDefinition => TemplateDefinition::marketing('a', 'en')->body(Body::text('Hi'))->buttons(Button::singleProduct()), 'pairs Header::product()'],
    'long single-product body' => [fn (): TemplateDefinition => TemplateDefinition::marketing('a', 'en')->header(Header::product())->body(Body::text(str_repeat('a', 161)))->buttons(Button::singleProduct()), 'at most 160'],
    'multi-product without text header' => [fn (): TemplateDefinition => TemplateDefinition::marketing('a', 'en')->body(Body::text('Hi'))->buttons(Button::multiProduct()), 'text header'],
    'utility multi-product' => [fn (): TemplateDefinition => TemplateDefinition::utility('a', 'en')->header(Header::text('Cart'))->body(Body::text('Hi'))->buttons(Button::multiProduct()), 'marketing templates'],
    'carousel with footer' => [fn (): TemplateDefinition => TemplateDefinition::marketing('a', 'en')->body(Body::text('Hi'))->footer(Footer::text('Bye'))->carousel(Card::image(HANDLE), Card::image(HANDLE)), 'only a body and its cards'],
    'two catalog buttons' => [fn (): TemplateDefinition => TemplateDefinition::marketing('a', 'en')->body(Body::text('Hi'))->buttons(Button::catalog(), Button::catalog()), 'at most 1 catalog'],
    'three card buttons' => [fn (): Card => Card::image(HANDLE)->buttons(Button::quickReply('A'), Button::quickReply('B'), Button::quickReply('C')), 'between 1 and 2'],
    'copy code on a card' => [fn (): Card => Card::image(HANDLE)->buttons(Button::copyCode('SAVE10')), 'must be one of: QUICK_REPLY, URL, PHONE_NUMBER'],
    'two buttons on a product card' => [fn (): Card => Card::product()->buttons(Button::singleProduct(), Button::url('Buy', 'https://example.com')), 'exactly one button'],
    'long card body' => [fn (): Card => Card::image(HANDLE)->body(str_repeat('a', 161)), 'card body text'],
    'single card' => [fn (): TemplateDefinition => TemplateDefinition::marketing('a', 'en')->body(Body::text('Hi'))->carousel(Card::image(HANDLE)), 'between 2 and 10'],
    'mismatched cards' => [fn (): TemplateDefinition => TemplateDefinition::marketing('a', 'en')->body(Body::text('Hi'))->carousel(Card::image(HANDLE)->body('A'), Card::image(HANDLE)), 'same header type, body and buttons'],
    'three product cards' => [fn (): TemplateDefinition => TemplateDefinition::marketing('a', 'en')->body(Body::text('Hi'))->carousel(...array_fill(0, 3, Card::product()->buttons(Button::singleProduct()))), 'exactly 2 cards'],
    'product card without button' => [fn (): TemplateDefinition => TemplateDefinition::marketing('a', 'en')->body(Body::text('Hi'))->carousel(Card::product(), Card::product()), 'needs a "View" or URL button'],
]);

it('sends product templates as Meta documents them', function (): void {
    $catalog = Template::to('16505551234')->name('intro_catalog_offer', 'en_US')->body(['100'])->button(TemplateButton::catalog(thumbnailProductRetailerId: '2lc20305pt'));
    $single = Template::to('16505551234')->name('spm_template_named_params', 'en_US')
        ->header(Parameter::product('194836987003835', 'nqryix03ez'))
        ->body(['code' => '10OFF']);
    $multi = Template::to('16505551234')->name('abandoned_cart', 'en_US')
        ->button(TemplateButton::multiProduct(0, '2lc20305pt', new ProductSection('Popular Bundles', '2lc20305pt', 'nqryix03ez')));
    $carousel = Template::to('16505551234')->name('carousel_template_product_cards_v1', 'en_US')
        ->cards(TemplateCard::product('194836987003835', 'vrpj01fvwp'), TemplateCard::product('194836987003835', 'nqryix03ez'));

    expect($catalog->toArray()['template']['components'][1])->toBe(['type' => 'button', 'sub_type' => 'CATALOG', 'index' => '0', 'parameters' => [['type' => 'action', 'action' => ['thumbnail_product_retailer_id' => '2lc20305pt']]]])
        ->and(TemplateButton::catalog()->toArray())->toBe(['type' => 'button', 'sub_type' => 'CATALOG', 'index' => '0'])
        ->and($single->toArray()['template']['components'])->toBe([
            ['type' => 'header', 'parameters' => [['type' => 'product', 'product' => ['product_retailer_id' => 'nqryix03ez', 'catalog_id' => '194836987003835']]]],
            ['type' => 'body', 'parameters' => [['type' => 'text', 'parameter_name' => 'code', 'text' => '10OFF']]],
        ])
        ->and($multi->toArray()['template']['components'][0])->toBe(['type' => 'button', 'sub_type' => 'mpm', 'index' => '0', 'parameters' => [['type' => 'action', 'action' => [
            'thumbnail_product_retailer_id' => '2lc20305pt',
            'sections' => [['title' => 'Popular Bundles', 'product_items' => [['product_retailer_id' => '2lc20305pt'], ['product_retailer_id' => 'nqryix03ez']]]],
        ]]]])
        ->and($carousel->toArray()['template']['components'][0]['cards'][1])->toBe(['card_index' => 1, 'components' => [
            ['type' => 'header', 'parameters' => [['type' => 'product', 'product' => ['product_retailer_id' => 'nqryix03ez', 'catalog_id' => '194836987003835']]]],
        ]]);
});

it('limits multi-product template sections', function (Closure $build, string $message): void {
    expect($build)->toThrow(InvalidMessage::class, $message);
})->with([
    'no sections' => [fn (): TemplateButton => TemplateButton::multiProduct(0, 'a'), 'between 1 and 10'],
    'eleven sections' => [fn (): TemplateButton => TemplateButton::multiProduct(0, 'a', ...array_map(fn (int $i): ProductSection => new ProductSection("S{$i}", "sku-{$i}"), range(1, 11))), 'between 1 and 10'],
    'thirty-one products' => [fn (): TemplateButton => TemplateButton::multiProduct(0, 'a', new ProductSection(null, ...skus(31))), 'between 1 and 30'],
    'untitled sections' => [fn (): TemplateButton => TemplateButton::multiProduct(0, 'a', new ProductSection('A', 'a'), new ProductSection(null, 'b')), 'each need a title'],
]);

it('reads and changes commerce settings', function (): void {
    [$client, $graph] = fakeGraph([
        graphJson(['data' => [['is_cart_enabled' => false, 'is_catalog_visible' => true, 'id' => '727705352028726']]]),
        graphJson(['success' => true]),
        graphJson(['success' => true]),
    ]);

    $settings = $client->commerceSettings()->retrieve();
    $client->commerceSettings()->setCartEnabled(true);
    $client->commerceSettings()->setCatalogVisible(false);

    expect($settings->isCartEnabled)->toBeFalse()
        ->and($settings->isCatalogVisible)->toBeTrue()
        ->and((string) $graph->request(0)->getUri())->toEndWith('/106540352242922/whatsapp_commerce_settings')
        ->and($graph->request(1)->getMethod())->toBe('POST')
        ->and($graph->request(1)->getUri()->getQuery())->toBe('is_cart_enabled=true')
        ->and($graph->request(2)->getUri()->getQuery())->toBe('is_catalog_visible=false');
});

it('fakes commerce settings from Meta\'s defaults', function (): void {
    $fake = new CommerceSettingsFake;
    $defaults = $fake->retrieve();
    $fake->setCatalogVisible(true);

    expect($defaults->isCartEnabled)->toBeTrue()
        ->and($defaults->isCatalogVisible)->toBeFalse()
        ->and($fake->retrieve()->isCatalogVisible)->toBeTrue();
});

it('routes orders', function (): void {
    expect(Filter::order()->match(firstMessage('order')))->toBe([])
        ->and(Filter::order()->match(firstMessage('reaction')))->toBeNull();
});

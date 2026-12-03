<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\Concerns\HasFooter;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * Up to 30 products from your catalog in sections, which the user can browse, add to a
 * cart and order. Only within a conversation the user started.
 *
 *     ProductList::to($customer)
 *         ->header('Massage oils')
 *         ->body('Our best sellers')
 *         ->catalog('1537035643838784')
 *         ->section('Relaxing', 'lavender-100', 'chamomile-100')
 *         ->section('Warming', 'ginger-100');
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/catalogs/multi-product-messages
 */
final class ProductList extends InteractiveMessage
{
    use HasFooter;

    private ?string $catalogId = null;

    /** @var list<ProductSection> */
    private array $sections = [];

    /**
     * Product lists need a text header.
     */
    public function header(string $text): self
    {
        $message = clone $this;
        $message->header = Header::text($text);

        return $message;
    }

    public function catalog(string $catalogId): self
    {
        $message = clone $this;
        $message->catalogId = Assert::filled($catalogId, 'catalog ID');

        return $message;
    }

    /**
     * Adds a section. The title may be left out only while the list has a single section.
     */
    public function section(?string $title, string ...$productRetailerIds): self
    {
        $sections = [...$this->sections, new ProductSection($title, ...$productRetailerIds)];
        ProductSection::assertFitTogether($sections);

        $message = clone $this;
        $message->sections = $sections;

        return $message;
    }

    protected function interactiveType(): string
    {
        return 'product_list';
    }

    protected function action(): array
    {
        if (! $this->header instanceof Header) {
            throw InvalidMessage::missing('header', $this);
        }

        if ($this->catalogId === null) {
            throw InvalidMessage::missing('catalog', $this);
        }

        if ($this->sections === []) {
            throw InvalidMessage::missing('section', $this);
        }

        return [
            'catalog_id' => $this->catalogId,
            'sections' => array_map(static fn (ProductSection $section): array => $section->toArray(), $this->sections),
        ];
    }
}

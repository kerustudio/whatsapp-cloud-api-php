<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns;

use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\FontWeight;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;

/**
 * @internal
 */
trait FormatsText
{
    public function fontWeight(FontWeight|Expression $weight): self
    {
        return $this->with('font-weight', $weight instanceof FontWeight ? $weight->value : $weight);
    }

    public function bold(): self
    {
        return $this->fontWeight(FontWeight::Bold);
    }

    public function italic(): self
    {
        return $this->fontWeight(FontWeight::Italic);
    }

    public function strikethrough(bool|Expression $strikethrough = true): self
    {
        return $this->with('strikethrough', $strikethrough);
    }

    /**
     * Reads the text as limited markdown: bold, italic, strikethrough, links and lists.
     */
    public function markdown(bool $markdown = true): self
    {
        return $this->with('markdown', $markdown);
    }
}

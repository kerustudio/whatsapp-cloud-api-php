<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates\Library;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Footer;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateDefinition;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateCategory;

/**
 * A template created from a Template Library template. Its content is fixed and already
 * categorized, so it can be approved without review. Only the business's buttons and the
 * optional lines of authentication templates are chosen.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/template-library#creating-templates
 */
final class LibraryTemplate
{
    /** @var list<LibraryButton> */
    private array $buttons = [];

    /** @var array<string, bool|int> */
    private array $bodyInputs = [];

    private function __construct(
        public readonly string $name,
        public readonly string $libraryTemplateName,
        public readonly string $language,
        public readonly TemplateCategory $category,
    ) {}

    /**
     * Library templates are utility or authentication templates.
     */
    public static function make(string $name, string $libraryTemplateName, string $language, TemplateCategory $category = TemplateCategory::Utility): self
    {
        if (! in_array($category, [TemplateCategory::Utility, TemplateCategory::Authentication], true)) {
            throw InvalidRequest::invalid('library template category', "must be UTILITY or AUTHENTICATION, not {$category->value}");
        }

        return new self(
            TemplateDefinition::name($name),
            Guard::filled($libraryTemplateName, 'library template name'),
            Guard::filled($language, 'template language'),
            $category,
        );
    }

    public function buttons(LibraryButton ...$buttons): self
    {
        $copy = clone $this;
        $copy->buttons = array_values($buttons);

        return $copy;
    }

    public function withContactNumber(): self
    {
        return $this->with('add_contact_number', true);
    }

    /**
     * Not available to every account. Meta ignores it where it isn't.
     */
    public function withLearnMoreLink(): self
    {
        return $this->with('add_learn_more_link', true);
    }

    public function withSecurityRecommendation(): self
    {
        return $this->with('add_security_recommendation', true);
    }

    /**
     * Not available to every account. Meta ignores it where it isn't.
     */
    public function withTrackPackageLink(): self
    {
        return $this->with('add_track_package_link', true);
    }

    public function codeExpiresAfter(int $minutes): self
    {
        if ($minutes < 1 || $minutes > Footer::MAX_CODE_EXPIRATION_MINUTES) {
            throw InvalidRequest::outOfRange('code expiration in minutes', $minutes, 1, Footer::MAX_CODE_EXPIRATION_MINUTES);
        }

        return $this->with('code_expiration_minutes', $minutes);
    }

    /**
     * The request body for creating the template.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'name' => $this->name,
            'language' => $this->language,
            'category' => $this->category->value,
            'library_template_name' => $this->libraryTemplateName,
            'library_template_button_inputs' => array_map(static fn (LibraryButton $button): array => $button->toArray(), $this->buttons),
            'library_template_body_inputs' => $this->bodyInputs,
        ], static fn (mixed $value): bool => $value !== []);
    }

    private function with(string $input, bool|int $value): self
    {
        $copy = clone $this;
        $copy->bodyInputs[$input] = $value;

        return $copy;
    }
}

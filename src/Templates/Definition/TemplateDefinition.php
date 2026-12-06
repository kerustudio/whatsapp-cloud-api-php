<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates\Definition;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Concerns\BuildsComponents;
use KeruStudio\WhatsAppCloudApi\Templates\ParameterFormat;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateCategory;

/**
 * A template to submit for review. Builders are immutable.
 *
 *     TemplateDefinition::utility('order_confirmation', 'en_US')
 *         ->body(Body::text('Thanks, {{first_name}}! Order {{order_id}} is confirmed.', [
 *             'first_name' => 'Pablo',
 *             'order_id' => '860198-230332',
 *         ]))
 *         ->buttons(Button::url('Track order', 'https://example.com/orders/{{1}}', 'https://example.com/orders/860198'));
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/overview
 */
final class TemplateDefinition
{
    use BuildsComponents;

    public const MAX_NAME_LENGTH = 512;

    private ?int $timeToLive = null;

    private bool $allowCategoryChange = false;

    private bool $linkTracking = true;

    private function __construct(
        public readonly string $name,
        public readonly string $language,
        public readonly TemplateCategory $category,
    ) {}

    public static function make(string $name, string $language, TemplateCategory $category): self
    {
        if ($category === TemplateCategory::FreeService) {
            throw InvalidRequest::invalid('template category', 'FREE_SERVICE is assigned by Meta and cannot be chosen');
        }

        return new self(self::name($name), Guard::filled($language, 'template language'), $category);
    }

    /**
     * A template name: at most 512 lowercase letters, digits and underscores.
     */
    public static function name(string $name): string
    {
        if (strlen($name) > self::MAX_NAME_LENGTH || preg_match('/^[a-z0-9_]+$/', $name) !== 1) {
            throw InvalidRequest::invalid("template name [{$name}]", 'must be at most 512 lowercase letters, digits and underscores');
        }

        return $name;
    }

    public static function marketing(string $name, string $language): self
    {
        return self::make($name, $language, TemplateCategory::Marketing);
    }

    public static function utility(string $name, string $language): self
    {
        return self::make($name, $language, TemplateCategory::Utility);
    }

    /**
     * An authentication template, which takes {@see Body::authentication()}, optionally
     * {@see Footer::codeExpiration()}, and one one-time password button.
     */
    public static function authentication(string $name, string $language): self
    {
        return self::make($name, $language, TemplateCategory::Authentication);
    }

    /**
     * How long WhatsApp tries to deliver messages of this template: 30 to 900 seconds for
     * authentication, 30 to 43,200 for utility, 43,200 to 2,592,000 for marketing (Marketing
     * Messages API only). Authentication and utility also take -1 for 30 days.
     */
    public function timeToLive(int $seconds): self
    {
        [$min, $max] = match ($this->category) {
            TemplateCategory::Authentication => [30, 900],
            TemplateCategory::Utility => [30, 43200],
            TemplateCategory::Marketing, TemplateCategory::FreeService => [43200, 2592000],
        };

        if (($seconds < $min || $seconds > $max) && ($seconds !== -1 || $this->category === TemplateCategory::Marketing)) {
            throw InvalidRequest::invalid('time-to-live', "of a {$this->category->value} template must be between {$min} and {$max} seconds".($this->category === TemplateCategory::Marketing ? '' : ', or -1 for 30 days').", not {$seconds}");
        }

        $copy = clone $this;
        $copy->timeToLive = $seconds;

        return $copy;
    }

    /**
     * Lets Meta move the template to the category it thinks fits, instead of rejecting it.
     */
    public function allowCategoryChange(bool $allow = true): self
    {
        $copy = clone $this;
        $copy->allowCategoryChange = $allow;

        return $copy;
    }

    /**
     * Stops Meta tracking clicks on the template's URL buttons, which it does by default.
     */
    public function withoutLinkTracking(): self
    {
        $copy = clone $this;
        $copy->linkTracking = false;

        return $copy;
    }

    /**
     * The request body for creating the template.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $components = $this->componentSet() ?? throw InvalidRequest::invalid("template [{$this->name}]", 'needs a body');

        $this->assertFitsCategory($components);

        $body = [
            'name' => $this->name,
            'language' => $this->language,
            'category' => $this->category->value,
        ];

        if ($components->opensOrder()) {
            $body['display_format'] = 'ORDER_DETAILS';
        }

        if ($components->parameterFormat instanceof ParameterFormat) {
            $body['parameter_format'] = $components->parameterFormat->value;
        }

        $body['components'] = $components->toArray();

        if ($this->timeToLive !== null) {
            $body['message_send_ttl_seconds'] = $this->timeToLive;
        }

        if ($this->allowCategoryChange) {
            $body['allow_category_change'] = true;
        }

        if (! $this->linkTracking) {
            $body['cta_url_link_tracking_opted_out'] = true;
        }

        return $body;
    }

    private function assertFitsCategory(ComponentSet $components): void
    {
        $isAuthentication = $this->category === TemplateCategory::Authentication;

        if ($isAuthentication && (! $components->isAuthentication() || ! $components->hasOtpButton())) {
            throw InvalidRequest::invalid('authentication template', 'needs Body::authentication() and a one-time password button');
        }

        if (! $isAuthentication && ($components->isAuthentication() || $components->hasOtpButton())) {
            throw InvalidRequest::invalid("{$this->category->value} template", 'cannot use the authentication body or one-time password buttons');
        }

        if ($components->headerFormat() === 'LOCATION' && ! in_array($this->category, [TemplateCategory::Utility, TemplateCategory::Marketing], true)) {
            throw InvalidRequest::invalid('location header', 'is only for utility and marketing templates');
        }

        if ($components->isMarketingOnly() && $this->category !== TemplateCategory::Marketing) {
            throw InvalidRequest::invalid('multi-product and carousel templates', 'are marketing templates');
        }

        if ($isAuthentication && $components->headerFormat() !== null) {
            throw InvalidRequest::invalid('authentication template', 'cannot have a header');
        }
    }
}

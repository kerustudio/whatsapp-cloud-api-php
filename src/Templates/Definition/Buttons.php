<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates\Definition;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Templates\ParameterFormat;

/**
 * A template's buttons, checked against Meta's limits: up to 10 in all, of which at most
 * 2 URL, 1 phone number and 1 copy code button, with quick replies kept together.
 */
final readonly class Buttons implements Component
{
    public const MAX_BUTTONS = 10;

    public const MAX_WITH_PAYMENT_REQUESTS = 3;

    /**
     * Per-type limits Meta documents.
     */
    private const LIMITS = ['URL' => 2, 'PHONE_NUMBER' => 1, 'COPY_CODE' => 1, 'OTP' => 1, 'CATALOG' => 1, 'MPM' => 1, 'SPM' => 1, 'ORDER_DETAILS' => 1];

    /**
     * @param  list<Button>  $buttons
     */
    private function __construct(public array $buttons) {}

    public static function of(Button ...$buttons): self
    {
        $buttons = array_values($buttons);

        if ($buttons === [] || count($buttons) > self::MAX_BUTTONS) {
            throw InvalidRequest::count('template buttons', 1, self::MAX_BUTTONS);
        }

        $counts = array_count_values(array_map(static fn (Button $button): string => $button->type, $buttons));

        foreach (self::LIMITS as $type => $limit) {
            if (($counts[$type] ?? 0) > $limit) {
                throw InvalidRequest::invalid('template buttons', 'can include at most '.$limit.' '.strtolower(str_replace('_', ' ', $type)).' button'.($limit === 1 ? '' : 's'));
            }
        }

        if (isset($counts['PAYMENT_REQUEST']) && count($buttons) > self::MAX_WITH_PAYMENT_REQUESTS) {
            throw InvalidRequest::invalid('template buttons', 'can number at most '.self::MAX_WITH_PAYMENT_REQUESTS.' with a payment request button');
        }

        if (isset($counts['OTP']) && count($buttons) > 1) {
            throw InvalidRequest::invalid('template buttons', 'of an authentication template are its one-time password button only');
        }

        if (! self::quickRepliesGrouped($buttons)) {
            throw InvalidRequest::invalid('template buttons', 'must keep quick replies together, before or after the other buttons');
        }

        return new self($buttons);
    }

    public function type(): string
    {
        return 'BUTTONS';
    }

    public function hasOtp(): bool
    {
        foreach ($this->buttons as $button) {
            if ($button->isOtp()) {
                return true;
            }
        }

        return false;
    }

    public function has(string $type): bool
    {
        foreach ($this->buttons as $button) {
            if ($button->type === $type) {
                return true;
            }
        }

        return false;
    }

    public function parameterFormat(): ?ParameterFormat
    {
        return null;
    }

    public function toArray(): array
    {
        return ['type' => 'BUTTONS', 'buttons' => array_map(static fn (Button $button): array => $button->toArray(), $this->buttons)];
    }

    /**
     * @param  list<Button>  $buttons
     */
    private static function quickRepliesGrouped(array $buttons): bool
    {
        $switches = 0;

        for ($i = 1, $count = count($buttons); $i < $count; $i++) {
            if ($buttons[$i]->isQuickReply() !== $buttons[$i - 1]->isQuickReply()) {
                $switches++;
            }
        }

        return $switches <= 1;
    }
}

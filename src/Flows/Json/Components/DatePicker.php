<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components;

use DateTimeImmutable;
use DateTimeInterface;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Action;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\CanBeDisabled;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\CanBeHidden;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\HasHelperText;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\HasProperties;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Value;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * A date input. Dates are `YYYY-MM-DD`, free of time zones, as Flow JSON 5.0 and later read them.
 */
final readonly class DatePicker implements Component
{
    use CanBeDisabled;
    use CanBeHidden;
    use HasHelperText;
    use HasProperties;

    public const TYPE = 'DatePicker';

    public const MAX_LABEL = 40;

    public const MAX_ERROR_MESSAGE = 80;

    public static function make(string $name, string|Expression $label): self
    {
        return new self(['name' => Guard::filled($name, 'input name'), 'label' => Value::text($label, self::MAX_LABEL, 'date picker label')]);
    }

    public function minDate(DateTimeInterface|string|Expression $date): self
    {
        return $this->with('min-date', $this->date($date));
    }

    public function maxDate(DateTimeInterface|string|Expression $date): self
    {
        return $this->with('max-date', $this->date($date));
    }

    /**
     * @param  list<DateTimeInterface|string>|Expression  $dates
     */
    public function unavailableDates(array|Expression $dates): self
    {
        return $this->with('unavailable-dates', $dates instanceof Expression ? $dates : array_map($this->date(...), $dates));
    }

    public function initValue(DateTimeInterface|string|Expression $date): self
    {
        return $this->with('init-value', $this->date($date));
    }

    public function errorMessage(string|Expression $message): self
    {
        return $this->with('error-message', Value::text($message, self::MAX_ERROR_MESSAGE, 'error message'));
    }

    /**
     * Asks your endpoint when the user picks a date. Only `data_exchange` is supported.
     */
    public function onSelect(Action $action): self
    {
        return $this->with('on-select-action', $action->allowedOn(self::TYPE, Action::DATA_EXCHANGE));
    }

    private function date(DateTimeInterface|string|Expression $date): string|Expression
    {
        if ($date instanceof Expression) {
            return $date;
        }

        if ($date instanceof DateTimeInterface) {
            return $date->format('Y-m-d');
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if (! $parsed instanceof DateTimeImmutable || $parsed->format('Y-m-d') !== $date) {
            throw InvalidRequest::invalid("date [{$date}]", 'must be a real date written YYYY-MM-DD');
        }

        return $date;
    }
}

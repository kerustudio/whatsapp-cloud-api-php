<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The hours a number takes user-initiated calls, in a time zone. Each day opens at most twice,
 * and up to 20 holidays override the week. Saved call hours replace the ones before.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/calling/call-settings
 */
final readonly class CallHours
{
    public const MAX_STRETCHES_PER_DAY = 2;

    public const MAX_HOLIDAYS = 20;

    /**
     * @param  array<value-of<DayOfWeek>, list<OpeningHours>>  $week
     * @param  array<string, OpeningHours>  $holidays  by date
     */
    private function __construct(
        public bool $enabled,
        public string $timezone,
        public array $week,
        public array $holidays,
    ) {}

    /**
     * Call hours in a time zone such as `Africa/Kampala`, before any day is opened.
     */
    public static function in(string $timezone): self
    {
        if (trim($timezone) === '') {
            throw InvalidRequest::empty('call hours time zone');
        }

        return new self(true, $timezone, [], []);
    }

    /**
     * Call hours turned off, so calls are taken at any time.
     */
    public static function always(string $timezone): self
    {
        return new self(false, self::in($timezone)->timezone, [], []);
    }

    /**
     * Reads the `call_hours` object Meta returns.
     *
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $week = [];
        $holidays = [];

        foreach (Data::objects($data, 'weekly_operating_hours') as $entry) {
            $day = DayOfWeek::tryFrom(Data::string($entry, 'day_of_week') ?? '');
            $hours = OpeningHours::from($entry, 'open_time', 'close_time');

            if ($day instanceof DayOfWeek && $hours instanceof OpeningHours) {
                $week[$day->value][] = $hours;
            }
        }

        foreach (Data::objects($data, 'holiday_schedule') as $entry) {
            $date = Data::string($entry, 'date');
            $hours = OpeningHours::from($entry, 'start_time', 'end_time');

            if ($date !== null && $hours instanceof OpeningHours) {
                $holidays[$date] = $hours;
            }
        }

        return new self(Data::string($data, 'status') === 'ENABLED', Data::string($data, 'timezone_id') ?? '', $week, $holidays);
    }

    /**
     * Opens for calls on the day, up to twice a day without overlapping.
     */
    public function open(DayOfWeek $day, string $opens, string $closes): self
    {
        $hours = OpeningHours::between($opens, $closes);
        $stretches = $this->week[$day->value] ?? [];

        if (count($stretches) === self::MAX_STRETCHES_PER_DAY) {
            throw InvalidRequest::invalid('call hours', 'can open at most '.self::MAX_STRETCHES_PER_DAY.' times on '.ucfirst(strtolower($day->value)));
        }

        foreach ($stretches as $stretch) {
            if ($stretch->overlaps($hours)) {
                throw InvalidRequest::invalid('call hours', "overlap on {$day->value}");
            }
        }

        return new self($this->enabled, $this->timezone, [...$this->week, $day->value => [...$stretches, $hours]], $this->holidays);
    }

    /**
     * Opens the same hours on each of the days.
     *
     * @param  list<DayOfWeek>  $days
     */
    public function openOn(array $days, string $opens, string $closes): self
    {
        $hours = $this;

        foreach ($days as $day) {
            $hours = $hours->open($day, $opens, $closes);
        }

        return $hours;
    }

    /**
     * Replaces the weekly hours on a date, given as `YYYY-MM-DD`. Up to 20 dates.
     */
    public function holiday(string $date, string $starts, string $ends): self
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw InvalidRequest::invalid('holiday date', "must be a date such as 2026-12-25, not {$date}");
        }

        $holidays = [...$this->holidays, $date => OpeningHours::between($starts, $ends)];

        if (count($holidays) > self::MAX_HOLIDAYS) {
            throw InvalidRequest::count('holidays', 0, self::MAX_HOLIDAYS);
        }

        return new self($this->enabled, $this->timezone, $this->week, $holidays);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        if ($this->enabled && $this->week === []) {
            throw InvalidRequest::invalid('call hours', 'need at least one day open, or CallHours::always() for no limits');
        }

        $week = [];

        foreach (DayOfWeek::cases() as $day) {
            foreach ($this->week[$day->value] ?? [] as $hours) {
                $week[] = ['day_of_week' => $day->value, 'open_time' => $hours->opens, 'close_time' => $hours->closes];
            }
        }

        $holidays = [];

        foreach ($this->holidays as $date => $hours) {
            $holidays[] = ['date' => $date, 'start_time' => $hours->opens, 'end_time' => $hours->closes];
        }

        return array_filter([
            'status' => $this->enabled ? 'ENABLED' : 'DISABLED',
            'timezone_id' => $this->timezone,
            'weekly_operating_hours' => $week,
            'holiday_schedule' => $holidays,
        ], static fn (string|array $value): bool => $value !== []);
    }
}

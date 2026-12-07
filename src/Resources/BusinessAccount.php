<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\BusinessAccounts\ScheduledCampaign;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\BusinessAccountContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Responses\BusinessAccounts\Activity;
use KeruStudio\WhatsAppCloudApi\Responses\BusinessAccounts\BusinessAccountInfo;
use KeruStudio\WhatsAppCloudApi\Responses\BusinessAccounts\CampaignSchedule;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * The client's WhatsApp Business Account: its details, webhook subscriptions, activity history
 * and scheduled template campaigns. Its time zone and currency are fixed once a line of credit
 * is attached.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/whatsapp-business-accounts
 */
final readonly class BusinessAccount implements BusinessAccountContract
{
    public const MAX_PER_PAGE = 100;

    public function __construct(
        private TransporterContract $transporter,
        private string $businessAccountId,
    ) {}

    public function retrieve(): BusinessAccountInfo
    {
        $data = $this->transporter->request(Payload::get($this->businessAccountId, ['fields' => BusinessAccountInfo::FIELDS]));

        return BusinessAccountInfo::from($data) ?? throw UnexpectedResponse::missing('business account ID', $data);
    }

    /**
     * @param  string|null  $timezoneId  one of Meta's numeric time zone IDs
     */
    public function update(?string $name = null, ?string $timezoneId = null): void
    {
        if ($name === null && $timezoneId === null) {
            throw InvalidRequest::invalid('business account update', 'changes nothing');
        }

        $body = array_filter([
            'name' => $name === null ? null : Guard::filled($name, 'business account name'),
            'timezone_id' => $timezoneId === null ? null : Guard::filled($timezoneId, 'time zone ID'),
        ], static fn (?string $value): bool => $value !== null);

        $this->transporter->request(Payload::post($this->businessAccountId, $body));
    }

    public function subscriptions(): WebhookSubscriptions
    {
        return new WebhookSubscriptions($this->transporter, $this->businessAccountId);
    }

    /**
     * Changes made to the account, such as templates added, numbers registered and users
     * given access.
     *
     * @return Page<Activity>
     */
    public function activities(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        return $this->page('activities', Activity::FIELDS, Activity::from(...), $limit, $after, $before);
    }

    /**
     * @return Page<CampaignSchedule>
     */
    public function schedules(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        return $this->page('schedules', CampaignSchedule::FIELDS, CampaignSchedule::from(...), $limit, $after, $before);
    }

    /**
     * Schedules the campaign, and returns the schedule's ID.
     */
    public function scheduleCampaign(ScheduledCampaign $campaign): string
    {
        $data = $this->transporter->request(Payload::post($this->businessAccountId.'/schedules', $campaign->toArray()));

        return Data::id($data, 'id') ?? throw UnexpectedResponse::missing('schedule ID', $data);
    }

    /**
     * @template T
     *
     * @param  callable(array<string, mixed>): ?T  $map
     * @return Page<T>
     */
    private function page(string $edge, string $fields, callable $map, ?int $limit, ?string $after, ?string $before): Page
    {
        Guard::range($limit, 1, self::MAX_PER_PAGE, 'page size');

        $data = $this->transporter->request(Payload::get(
            $this->businessAccountId.'/'.$edge,
            ['fields' => $fields, ...Page::query($limit, $after, $before)],
        ));

        return Page::from($data, Data::objects($data, 'data'), $map);
    }
}

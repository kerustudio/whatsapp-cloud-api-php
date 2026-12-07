<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\OfficialBusinessAccountContract;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\OfficialBusinessApplication;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\OfficialBusinessStatus;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\OfficialBusinessAccountStatus;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\OfficialBusinessApplicationResult;

/**
 * An Official Business Account status that starts at `NOT_STARTED` and becomes `PENDING` on
 * request. A request while one is pending or approved is refused.
 */
final class OfficialBusinessAccountFake implements OfficialBusinessAccountContract
{
    private OfficialBusinessStatus $status = OfficialBusinessStatus::NotStarted;

    /** @var list<OfficialBusinessApplication> */
    private array $applications = [];

    public function status(): OfficialBusinessAccountStatus
    {
        return new OfficialBusinessAccountStatus($this->status->value);
    }

    public function apply(OfficialBusinessApplication $application): OfficialBusinessApplicationResult
    {
        if (in_array($this->status, [OfficialBusinessStatus::Pending, OfficialBusinessStatus::Approved], true)) {
            throw FakeErrors::invalidParameter("The phone number's Official Business Account status is already {$this->status->value}.");
        }

        $this->applications[] = $application;
        $this->status = OfficialBusinessStatus::Pending;

        return new OfficialBusinessApplicationResult(true, null, $this->status(), 'fake-oba-request-'.count($this->applications));
    }

    /**
     * Sets the status, as Meta's review would.
     */
    public function setStatus(OfficialBusinessStatus $status): self
    {
        $this->status = $status;

        return $this;
    }

    /**
     * @return list<OfficialBusinessApplication>
     */
    public function applications(): array
    {
        return $this->applications;
    }
}

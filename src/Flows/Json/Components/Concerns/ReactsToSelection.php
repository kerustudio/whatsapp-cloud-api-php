<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns;

use KeruStudio\WhatsAppCloudApi\Flows\Json\Action;

/**
 * @internal
 */
trait ReactsToSelection
{
    /**
     * Runs when the user picks an option: `update_data` to change the screen at once, or
     * `data_exchange` to ask your endpoint.
     */
    public function onSelect(Action $action): self
    {
        return $this->with('on-select-action', $action->allowedOn(self::TYPE, Action::DATA_EXCHANGE, Action::UPDATE_DATA));
    }
}

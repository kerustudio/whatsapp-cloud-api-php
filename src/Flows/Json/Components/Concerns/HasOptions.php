<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns;

use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Option;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * @internal
 */
trait HasOptions
{
    /**
     * Options given here, or screen data holding them, such as `Expression::data('services')`.
     *
     * @param  list<Option>|Expression  $options
     * @return list<Option>|Expression
     */
    private static function options(array|Expression $options, int $max): array|Expression
    {
        if ($options instanceof Expression) {
            return $options;
        }

        return Guard::count($options, 1, $max, self::TYPE.' options');
    }
}

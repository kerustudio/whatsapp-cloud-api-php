<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Templates;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;

/**
 * @internal
 */
final class Parameters
{
    /**
     * Reads body values: a list fills positional parameters in order, string keys name them.
     * Plain values become text parameters.
     *
     * @param  array<array-key, Parameter|string|int|float>  $values
     * @return list<array<string, mixed>>
     */
    public static function body(array $values): array
    {
        $parameters = [];

        foreach ($values as $key => $value) {
            $parameter = $value instanceof Parameter ? $value : Parameter::text((string) $value);

            if ($parameter->isHeaderOnly()) {
                throw InvalidMessage::invalid('body', "can't take a {$parameter->type} parameter");
            }

            if (is_string($key)) {
                $parameter = $parameter->named($key);
            }

            $parameters[] = $parameter->toArray();
        }

        $named = array_filter($parameters, static fn (array $parameter): bool => isset($parameter['parameter_name']));

        if ($named !== [] && count($named) !== count($parameters)) {
            throw InvalidMessage::invalid('body', 'mixes named and positional parameters');
        }

        return $parameters;
    }
}

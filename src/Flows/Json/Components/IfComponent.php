<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\HasProperties;
use KeruStudio\WhatsAppCloudApi\Flows\Json\ComponentTree;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Value;

/**
 * Meta's `If`: shows one set of components or another depending on a condition, such as
 * `Expression::raw('${form.age} >= 18')`. Named so because `If` is a PHP keyword.
 */
final readonly class IfComponent implements Component
{
    use HasProperties;

    public const TYPE = 'If';

    public const MAX_NESTING = 3;

    /**
     * @param  list<Component>  $then
     * @param  list<Component>  $else
     */
    public static function make(string|Expression $condition, array $then, array $else = []): self
    {
        if ($then === []) {
            throw InvalidRequest::empty('If then branch');
        }

        $thenHasFooter = self::footers(Value::renderAll($then)) > 0;
        $elseHasFooter = self::footers(Value::renderAll($else)) > 0;

        if ($thenHasFooter !== $elseHasFooter) {
            throw InvalidRequest::invalid('If', 'with a footer in one branch needs one in the other');
        }

        $properties = ['condition' => $condition instanceof Expression ? $condition : Expression::raw($condition), 'then' => $then];

        if ($else !== []) {
            $properties['else'] = $else;
        }

        $if = new self($properties);

        if (self::depth($if->toArray()) > self::MAX_NESTING) {
            throw InvalidRequest::invalid('If', 'can nest at most '.self::MAX_NESTING.' deep');
        }

        return $if;
    }

    /**
     * Footers directly in the branch. A footer inside a nested `If` is refused.
     *
     * @param  array<array-key, mixed>  $branch
     */
    private static function footers(array $branch): int
    {
        $footers = 0;

        foreach ($branch as $component) {
            if (! is_array($component)) {
                continue;
            }

            if (($component['type'] ?? null) === Footer::TYPE) {
                $footers++;
            }

            foreach (ComponentTree::branches($component) as $nested) {
                foreach (ComponentTree::flatten($nested) as $deeper) {
                    if (($deeper['type'] ?? null) === Footer::TYPE) {
                        throw InvalidRequest::invalid('Footer', 'can only sit in the first level of an If');
                    }
                }
            }
        }

        return $footers;
    }

    /**
     * @param  array<array-key, mixed>  $component
     */
    private static function depth(array $component): int
    {
        $deepest = 0;

        foreach (ComponentTree::branches($component) as $branch) {
            foreach ($branch as $child) {
                if (is_array($child)) {
                    $deepest = max($deepest, self::depth($child));
                }
            }
        }

        return (($component['type'] ?? null) === self::TYPE ? 1 : 0) + $deepest;
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json;

/**
 * Walks rendered components, including those inside `If` branches and `Switch` cases.
 *
 * @internal
 */
final class ComponentTree
{
    /**
     * Every component, nested ones included.
     *
     * @param  array<array-key, mixed>  $components
     * @return list<array<array-key, mixed>>
     */
    public static function flatten(array $components): array
    {
        $flat = [];

        foreach (self::components($components) as $component) {
            $flat[] = $component;

            foreach (self::branches($component) as $branch) {
                array_push($flat, ...self::flatten($branch));
            }
        }

        return $flat;
    }

    /**
     * A string property of each component that has it, such as every `type` or input `name`.
     *
     * @param  list<array<array-key, mixed>>  $components
     * @return list<string>
     */
    public static function strings(array $components, string $property): array
    {
        return array_values(array_filter(array_column($components, $property), is_string(...)));
    }

    /**
     * How many components of each type a user can see at once: only one `If` branch or
     * `Switch` case shows, so each counts with its largest alternative.
     *
     * @param  array<array-key, mixed>  $components
     * @return array<string, int>
     */
    public static function visibleCounts(array $components): array
    {
        $counts = [];

        foreach (self::components($components) as $component) {
            $type = is_string($component['type'] ?? null) ? $component['type'] : '';
            $counts[$type] = ($counts[$type] ?? 0) + 1;

            $largest = [];

            foreach (self::branches($component) as $branch) {
                foreach (self::visibleCounts($branch) as $branchType => $count) {
                    $largest[$branchType] = max($largest[$branchType] ?? 0, $count);
                }
            }

            foreach ($largest as $branchType => $count) {
                $counts[$branchType] = ($counts[$branchType] ?? 0) + $count;
            }
        }

        return $counts;
    }

    /**
     * The alternatives nested in an `If` or `Switch`.
     *
     * @param  array<array-key, mixed>  $component
     * @return list<array<array-key, mixed>>
     */
    public static function branches(array $component): array
    {
        $branches = [];

        foreach (['then', 'else'] as $key) {
            if (is_array($component[$key] ?? null)) {
                $branches[] = $component[$key];
            }
        }

        if (is_array($component['cases'] ?? null)) {
            foreach ($component['cases'] as $case) {
                if (is_array($case)) {
                    $branches[] = $case;
                }
            }
        }

        return $branches;
    }

    /**
     * @param  array<array-key, mixed>  $components
     * @return list<array<array-key, mixed>>
     */
    private static function components(array $components): array
    {
        return array_values(array_filter($components, is_array(...)));
    }
}

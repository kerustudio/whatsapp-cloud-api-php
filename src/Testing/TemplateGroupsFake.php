<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\TemplateGroupsContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Resources\TemplateGroups;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateGroupInfo;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * Template groups of the fake's own templates. As with Meta, names are unique and a template
 * is in one group at most.
 */
final class TemplateGroupsFake implements TemplateGroupsContract
{
    /**
     * Groups by ID. PHP turns the numeric IDs into integer keys.
     *
     * @var array<array-key, array{name: string, description: ?string, templateIds: list<string>, createdAt: DateTimeImmutable, updatedAt: DateTimeImmutable}>
     */
    private array $groups = [];

    private int $sequence = 0;

    public function __construct(private readonly TemplatesFake $templates) {}

    public function create(string $name, array $templateIds, ?string $description = null): string
    {
        if ($templateIds === []) {
            throw InvalidRequest::empty('template IDs');
        }

        $id = (string) (9_000_000_000_000_000 + ++$this->sequence);
        $now = new DateTimeImmutable;
        $this->assertAvailable($this->name($name), $templateIds, $id);

        $this->groups[$id] = ['name' => $name, 'description' => Guard::optionalText($description, TemplateGroups::MAX_DESCRIPTION_LENGTH, 'template group description'), 'templateIds' => $templateIds, 'createdAt' => $now, 'updatedAt' => $now];

        return $id;
    }

    public function retrieve(string $groupId): TemplateGroupInfo
    {
        $group = $this->group($groupId);

        return new TemplateGroupInfo(
            $groupId,
            $group['name'],
            $group['description'],
            $group['createdAt'],
            $group['updatedAt'],
            new Page(array_map($this->templates->retrieve(...), $group['templateIds']), null, null, false),
        );
    }

    public function update(string $groupId, ?string $name = null, ?string $description = null, array $add = [], array $remove = []): void
    {
        $group = $this->group($groupId);

        if ($name === null && $description === null && $add === [] && $remove === []) {
            throw InvalidRequest::invalid('template group update', 'changes nothing');
        }

        $this->assertAvailable($name === null ? $group['name'] : $this->name($name), $add, $groupId);

        $this->groups[$groupId] = [
            ...$group,
            'name' => $name ?? $group['name'],
            'description' => Guard::optionalText($description, TemplateGroups::MAX_DESCRIPTION_LENGTH, 'template group description') ?? $group['description'],
            'templateIds' => array_values(array_diff([...$group['templateIds'], ...$add], $remove)),
            'updatedAt' => new DateTimeImmutable,
        ];
    }

    public function delete(string $groupId): void
    {
        $this->group($groupId);

        unset($this->groups[$groupId]);
    }

    private function name(string $name): string
    {
        return TemplateGroups::name($name);
    }

    /**
     * @param  list<string>  $templateIds
     */
    private function assertAvailable(string $name, array $templateIds, string $groupId): void
    {
        foreach ($templateIds as $templateId) {
            $this->templates->retrieve($templateId);
        }

        foreach ($this->groups as $id => $group) {
            if ((string) $id === $groupId) {
                continue;
            }

            if ($group['name'] === $name) {
                throw FakeErrors::invalidParameter("A template group named {$name} already exists.");
            }

            if (array_intersect($group['templateIds'], $templateIds) !== []) {
                throw FakeErrors::invalidParameter('A template can only be in one template group.');
            }
        }
    }

    /**
     * @return array{name: string, description: ?string, templateIds: list<string>, createdAt: DateTimeImmutable, updatedAt: DateTimeImmutable}
     */
    private function group(string $groupId): array
    {
        return $this->groups[Guard::filled($groupId, 'template group ID')] ?? throw FakeErrors::unknownObject($groupId);
    }
}

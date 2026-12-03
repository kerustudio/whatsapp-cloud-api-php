<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\TemplatesContract;
use KeruStudio\WhatsAppCloudApi\Resources\Templates;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateCreation;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateInfo;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateDefinition;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateUpdate;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateStatus;

/**
 * Keeps templates in memory. New templates are PENDING, as with Meta, until a test moves
 * them on with {@see setStatus()}. Definitions are still checked, so invalid ones fail.
 */
final class TemplatesFake implements TemplatesContract
{
    /**
     * Templates by ID. PHP turns the numeric IDs into integer keys.
     *
     * @var array<array-key, array<string, mixed>>
     */
    private array $templates = [];

    private int $sequence = 0;

    /**
     * Every matching template on one page.
     *
     * @return Page<TemplateInfo>
     */
    public function list(?string $name = null, ?TemplateStatus $status = null, ?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::positive($limit, 'page size');

        $templates = [];

        foreach ($this->templates as $template) {
            $info = TemplateInfo::from($template);

            if ($info instanceof TemplateInfo && ($name === null || $info->name === $name) && (! $status instanceof TemplateStatus || $info->status() === $status)) {
                $templates[] = $info;
            }
        }

        return new Page($templates, null, null, false);
    }

    public function retrieve(string $templateId): TemplateInfo
    {
        $template = $this->templates[$templateId] ?? throw FakeErrors::unknownObject($templateId);

        return TemplateInfo::from($template) ?? throw FakeErrors::unknownObject($templateId);
    }

    public function create(TemplateDefinition $template): TemplateCreation
    {
        $body = $template->toArray();
        $id = (string) (1_000_000_000_000_000 + ++$this->sequence);

        $this->templates[$id] = [...$body, 'id' => $id, 'status' => TemplateStatus::Pending->value];

        return new TemplateCreation($id, TemplateStatus::Pending->value, $template->category->value);
    }

    public function update(string $templateId, TemplateUpdate $changes): void
    {
        $this->retrieve($templateId);

        $this->templates[$templateId] = [...$this->templates[$templateId], ...$changes->toArray()];
    }

    public function delete(string $name): void
    {
        $this->templates = array_filter($this->templates, static fn (array $template): bool => ($template['name'] ?? null) !== $name);
    }

    public function deleteById(string $templateId, string $name): void
    {
        if ($this->retrieve($templateId)->name !== $name) {
            throw FakeErrors::unknownObject($templateId);
        }

        unset($this->templates[$templateId]);
    }

    /**
     * As with Meta, nothing is deleted when any ID is unknown.
     */
    public function deleteMany(string ...$templateIds): void
    {
        Guard::count($templateIds, 1, Templates::MAX_IDS_PER_DELETE, 'template IDs');

        foreach ($templateIds as $templateId) {
            $this->retrieve($templateId);
        }

        foreach ($templateIds as $templateId) {
            unset($this->templates[$templateId]);
        }
    }

    /**
     * Moves a template to a status, as Meta's review would.
     */
    public function setStatus(string $templateId, TemplateStatus $status): void
    {
        $this->retrieve($templateId);

        $this->templates[$templateId]['status'] = $status->value;
    }
}

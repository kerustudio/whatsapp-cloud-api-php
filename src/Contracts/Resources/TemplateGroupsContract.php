<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateGroupInfo;

interface TemplateGroupsContract
{
    /**
     * @param  list<string>  $templateIds
     */
    public function create(string $name, array $templateIds, ?string $description = null): string;

    public function retrieve(string $groupId): TemplateGroupInfo;

    /**
     * @param  list<string>  $add
     * @param  list<string>  $remove
     */
    public function update(string $groupId, ?string $name = null, ?string $description = null, array $add = [], array $remove = []): void;

    public function delete(string $groupId): void;
}

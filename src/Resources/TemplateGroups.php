<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\TemplateGroupsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateGroupInfo;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * Template groups of the WhatsApp Business Account, which measure a set of templates
 * together. Group names are unique, and a template is in one group at most. Removing a
 * template keeps what it already added to the group's analytics, and deleting a group keeps
 * its templates.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/template-groups
 */
final readonly class TemplateGroups implements TemplateGroupsContract
{
    public const MAX_NAME_LENGTH = 256;

    public const MAX_DESCRIPTION_LENGTH = 512;

    public function __construct(
        private TransporterContract $transporter,
        private string $businessAccountId,
    ) {}

    /**
     * Returns the new group's ID.
     */
    public function create(string $name, array $templateIds, ?string $description = null): string
    {
        $body = array_filter([
            'name' => self::name($name),
            'description' => Guard::optionalText($description, self::MAX_DESCRIPTION_LENGTH, 'template group description'),
            'whatsapp_business_templates' => $this->ids($templateIds, 'template IDs', 1),
        ], static fn (array|string|null $value): bool => $value !== null);

        $data = $this->transporter->request(Payload::post($this->businessAccountId.'/template_groups', $body));

        return Data::id($data, 'id') ?? throw UnexpectedResponse::missing('template group ID', $data);
    }

    public function retrieve(string $groupId): TemplateGroupInfo
    {
        return TemplateGroupInfo::from($this->transporter->request(Payload::get(Guard::filled($groupId, 'template group ID'))));
    }

    public function update(string $groupId, ?string $name = null, ?string $description = null, array $add = [], array $remove = []): void
    {
        $body = array_filter([
            'name' => $name === null ? null : self::name($name),
            'description' => Guard::optionalText($description, self::MAX_DESCRIPTION_LENGTH, 'template group description'),
            'add_templates' => $this->ids($add, 'templates to add'),
            'remove_templates' => $this->ids($remove, 'templates to remove'),
        ], static fn (array|string|null $value): bool => $value !== null && $value !== []);

        if ($body === []) {
            throw InvalidRequest::invalid('template group update', 'changes nothing');
        }

        $this->transporter->request(Payload::post(Guard::filled($groupId, 'template group ID'), $body));
    }

    public function delete(string $groupId): void
    {
        $this->transporter->request(Payload::delete(Guard::filled($groupId, 'template group ID')));
    }

    public static function name(string $name): string
    {
        return Guard::text(Guard::filled($name, 'template group name'), self::MAX_NAME_LENGTH, 'template group name');
    }

    /**
     * Template IDs as the integers Meta asks for.
     *
     * @param  list<string>  $templateIds
     * @return list<int>
     */
    private function ids(array $templateIds, string $what, int $min = 0): array
    {
        if (count($templateIds) < $min) {
            throw InvalidRequest::empty($what);
        }

        return array_map(static fn (string $templateId): int => preg_match('/^\d+$/', $templateId) === 1
            ? (int) $templateId
            : throw InvalidRequest::invalid("template ID [{$templateId}]", 'is not numeric'), $templateIds);
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\TemplatesContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateCreation;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateInfo;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateDefinition;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateUpdate;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateStatus;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * The message templates of a WhatsApp Business Account: list, create, edit and delete.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/template-management
 */
final readonly class Templates implements TemplatesContract
{
    public const MAX_IDS_PER_DELETE = 100;

    public function __construct(
        private TransporterContract $transporter,
        private string $businessAccountId,
    ) {}

    /**
     * Templates with every field this package reads, optionally only those with a name or
     * status.
     *
     * @return Page<TemplateInfo>
     */
    public function list(?string $name = null, ?TemplateStatus $status = null, ?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::positive($limit, 'page size');

        $query = ['fields' => TemplateInfo::FIELDS, ...Page::query($limit, $after, $before)];

        if ($name !== null) {
            $query['name'] = Guard::filled($name, 'template name');
        }

        if ($status instanceof TemplateStatus) {
            $query['status'] = $status->value;
        }

        $data = $this->transporter->request(Payload::get($this->path(), $query));

        return Page::from($data, Data::objects($data, 'data'), TemplateInfo::from(...));
    }

    public function retrieve(string $templateId): TemplateInfo
    {
        $data = $this->transporter->request(Payload::get(Guard::filled($templateId, 'template ID'), ['fields' => TemplateInfo::FIELDS]));

        return TemplateInfo::from($data) ?? throw UnexpectedResponse::missing('template ID', $data);
    }

    public function create(TemplateDefinition $template): TemplateCreation
    {
        return TemplateCreation::from($this->transporter->request(Payload::post($this->path(), $template->toArray())));
    }

    /**
     * Approved templates can be edited 10 times in 30 days, and once in 24 hours.
     */
    public function update(string $templateId, TemplateUpdate $changes): void
    {
        $this->transporter->request(Payload::post(Guard::filled($templateId, 'template ID'), $changes->toArray()));
    }

    /**
     * Deletes every template with the name, in every language. An approved template's
     * name can't be used again for 30 days.
     */
    public function delete(string $name): void
    {
        $this->transporter->request(Payload::delete($this->path(), ['name' => Guard::filled($name, 'template name')]));
    }

    /**
     * Deletes one language of a template: Meta asks for both its ID and name.
     */
    public function deleteById(string $templateId, string $name): void
    {
        $this->transporter->request(Payload::delete($this->path(), [
            'hsm_id' => Guard::filled($templateId, 'template ID'),
            'name' => Guard::filled($name, 'template name'),
        ]));
    }

    /**
     * Deletes up to 100 templates. If any ID is invalid, none are deleted.
     */
    public function deleteMany(string ...$templateIds): void
    {
        Guard::count($templateIds, 1, self::MAX_IDS_PER_DELETE, 'template IDs');

        foreach ($templateIds as $templateId) {
            if (preg_match('/^\d+$/', $templateId) !== 1) {
                throw InvalidRequest::invalid("template ID [{$templateId}]", 'is not numeric');
            }
        }

        $this->transporter->request(Payload::delete($this->path(), ['hsm_ids' => '['.implode(',', $templateIds).']']));
    }

    private function path(): string
    {
        return $this->businessAccountId.'/message_templates';
    }
}

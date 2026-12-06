<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Templates;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Templates\ParameterFormat;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateCategory;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateStatus;

/**
 * A template as Meta stores it. Status and category stay as sent, since Meta adds values,
 * and {@see status()} and {@see category()} read them. Templates created from the Template
 * Library name the library template, and their parameters are checked against its types
 * when sent.
 */
final readonly class TemplateInfo
{
    /**
     * Fields requested for every template.
     */
    public const FIELDS = 'id,name,language,status,category,sub_category,parameter_format,components,rejected_reason,quality_score,message_send_ttl_seconds,cta_url_link_tracking_opted_out,library_template_name,last_updated_time';

    /**
     * @param  list<array<string, mixed>>  $components
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $id,
        public ?string $name,
        public ?string $language,
        public ?string $statusValue,
        public ?string $categoryValue,
        public ?string $subCategory,
        public ?ParameterFormat $parameterFormat,
        public array $components,
        public ?string $rejectedReason,
        public ?string $qualityScore,
        public ?int $timeToLive,
        public bool $linkTrackingOptedOut,
        public ?string $libraryTemplateName,
        public ?DateTimeImmutable $updatedAt,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $id = Data::string($data, 'id');

        if ($id === null) {
            return null;
        }

        $reason = Data::string($data, 'rejected_reason');

        return new self(
            $id,
            Data::string($data, 'name'),
            Data::string($data, 'language'),
            Data::string($data, 'status'),
            Data::string($data, 'category'),
            Data::string($data, 'sub_category'),
            ParameterFormat::tryFrom(strtoupper(Data::string($data, 'parameter_format') ?? '')),
            Data::objects($data, 'components'),
            $reason === 'NONE' ? null : $reason,
            Data::string(Data::object($data, 'quality_score'), 'score') ?? Data::string($data, 'quality_score'),
            Data::int($data, 'message_send_ttl_seconds'),
            Data::bool($data, 'cta_url_link_tracking_opted_out'),
            Data::string($data, 'library_template_name'),
            Data::time($data, 'last_updated_time'),
            $data,
        );
    }

    public function status(): ?TemplateStatus
    {
        return TemplateStatus::tryFrom(strtoupper($this->statusValue ?? ''));
    }

    public function category(): ?TemplateCategory
    {
        return TemplateCategory::tryFrom(strtoupper($this->categoryValue ?? ''));
    }

    public function isApproved(): bool
    {
        return $this->status() === TemplateStatus::Approved;
    }
}

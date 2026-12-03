<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Flows\FlowStatus;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\QualityRating;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateCategory;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateStatus;
use KeruStudio\WhatsAppCloudApi\Webhooks\Flows\FlowEvent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Templates\TemplateStatusUpdate;

it('reads an approved template, with its numeric ID as a string', function (): void {
    $update = parsedWebhook('message-template-status-update')->templateStatusUpdates()[0];

    expect($update->templateId)->toBe('1689556908129832')
        ->and($update->templateName)->toBe('order_confirmation')
        ->and($update->language)->toBe('en-US')
        ->and($update->status())->toBe(TemplateStatus::Approved)
        ->and($update->isApproved())->toBeTrue()
        ->and($update->reason)->toBeNull()
        ->and($update->category())->toBe(TemplateCategory::Utility);
});

it('reads why a template was rejected and what to change', function (): void {
    $update = parsedWebhook('message-template-status-update-2')->templateStatusUpdates()[0];

    expect($update->isRejected())->toBeTrue()
        ->and($update->reason)->toBe('INVALID_FORMAT')
        ->and($update->rejectionDetail)->toStartWith('Your template has parameters placed next to each other')
        ->and($update->recommendation)->toStartWith('Separate parameters');
});

it('reads disable dates, pauses and events that are not statuses', function (): void {
    $update = TemplateStatusUpdate::from([
        'event' => 'FLAGGED',
        'message_template_id' => 1,
        'disable_info' => ['disable_date' => 1751234563],
        'other_info' => ['title' => 'FIRST_PAUSE', 'description' => 'Your WhatsApp message template has been paused.'],
    ]);

    expect($update->status())->toBeNull()
        ->and($update->event)->toBe('FLAGGED')
        ->and($update->disabledAt?->getTimestamp())->toBe(1751234563)
        ->and($update->pauseTitle)->toBe('FIRST_PAUSE');
});

it('reads template quality changes', function (): void {
    $update = parsedWebhook('message-template-quality-update')->templateQualityUpdates()[0];

    expect($update->templateId)->toBe('806312974732579')
        ->and($update->previous())->toBe(QualityRating::Green)
        ->and($update->new())->toBe(QualityRating::Yellow);
});

it('tells impending category changes from completed ones', function (): void {
    $impending = parsedWebhook('template-category-update')->templateCategoryUpdates()[0];
    $completed = parsedWebhook('template-category-update-2')->templateCategoryUpdates()[0];

    expect($impending->isImpending())->toBeTrue()
        ->and($impending->category())->toBe(TemplateCategory::Marketing)
        ->and($impending->newCategory)->toBe('UTILITY')
        ->and($impending->changesAt?->getTimestamp())->toBe(1746169200)
        ->and($completed->isImpending())->toBeFalse()
        ->and($completed->previousCategory)->toBe('UTILITY')
        ->and($completed->category())->toBe(TemplateCategory::Marketing)
        ->and($completed->changesAt)->toBeNull();
});

it('reads edited template components', function (): void {
    $update = parsedWebhook('message-template-components-update')->templateComponentsUpdates()[0];

    expect($update->templateId)->toBe('1315502779341834')
        ->and($update->header)->toBe('Your order is confirmed!')
        ->and($update->body)->toStartWith('Thank you for your order, {{1}}!')
        ->and($update->footer)->toBe('Lucky Shrub: the Succulent Specialists!')
        ->and($update->buttons)->not->toBe([])
        ->and($update->buttons[0])->toHaveKey('message_template_button_type');
});

it('reads phone number quality and display name decisions', function (): void {
    $quality = parsedWebhook('phone-number-quality-update')->phoneNumberQualityUpdates()[0];
    $name = parsedWebhook('phone-number-name-update')->phoneNumberNameUpdates()[0];

    expect($quality->displayPhoneNumber)->toBe('15550783881')
        ->and($quality->event)->toBe('THROUGHPUT_UPGRADE')
        ->and($quality->currentLimit)->toBe('TIER_UNLIMITED')
        ->and($quality->maxDailyConversations)->toBeNull()
        ->and($name->isApproved())->toBeTrue()
        ->and($name->requestedName)->toBe('Lucky Shrub')
        ->and($name->rejectionReason)->toBeNull();
});

it('reads a flow\'s creation with its version warning', function (): void {
    $event = parsedWebhook('flows-status-change')->flowEvents()[0];

    expect($event->isStatusChange())->toBeTrue()
        ->and($event->flowId)->toBe('6627390910605886')
        ->and($event->oldStatus())->toBeNull()
        ->and($event->newStatus())->toBe(FlowStatus::Draft)
        ->and($event->warning)->toStartWith('Your current Flow version will freeze');
});

it('reads endpoint health alerts with their metrics', function (): void {
    $alert = parsedWebhook('flows-alert')->flowEvents()[0];
    $endpoint = parsedWebhook('flows-alert-2')->flowEvents()[0];

    expect($alert->event)->toBe(FlowEvent::CLIENT_ERROR_RATE)
        ->and($alert->isStatusChange())->toBeFalse()
        ->and($alert->isAlertActive())->toBeTrue()
        ->and($alert->errorRate)->toBe(14.28)
        ->and($alert->threshold)->toBe(10.0)
        ->and($alert->errors)->toHaveCount(2)
        ->and($alert->errors[0]->type)->toBe('INVALID_SCREEN_TRANSITION')
        ->and($alert->errors[0]->rate)->toBe(66.66)
        ->and($alert->errors[0]->count)->toBe(2)
        ->and($endpoint->event)->toBe(FlowEvent::ENDPOINT_ERROR_RATE);
});

it('reads latency and availability alerts', function (): void {
    $latency = FlowEvent::from(['event' => 'ENDPOINT_LATENCY', 'flow_id' => '1', 'p90_latency' => 8000, 'p50_latency' => 500, 'requests_count' => 34, 'threshold' => 7000, 'alert_state' => 'DEACTIVATED']);
    $availability = FlowEvent::from(['event' => 'ENDPOINT_AVAILABILITY', 'flow_id' => '12345678', 'alert_state' => 'ACTIVATED', 'availability' => 75, 'threshold' => 90]);

    expect($latency->p90Latency)->toBe(8000)
        ->and($latency->p50Latency)->toBe(500)
        ->and($latency->requestsCount)->toBe(34)
        ->and($latency->isAlertActive())->toBeFalse()
        ->and($availability->availability)->toBe(75.0);
});

it('finds parsed values of any kind', function (): void {
    $notification = parsedWebhook('flows-alert');

    expect($notification->values(FlowEvent::class))->toHaveCount(1)
        ->and($notification->values(TemplateStatusUpdate::class))->toBe([])
        ->and($notification->changes('flows')[0]->parsedAs(FlowEvent::class))->toBeInstanceOf(FlowEvent::class)
        ->and($notification->changes('flows')[0]->parsedAs(TemplateStatusUpdate::class))->toBeNull();
});

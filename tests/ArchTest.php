<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Exceptions\WhatsAppException;
use KeruStudio\WhatsAppCloudApi\Factory;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\InteractiveMessage;
use KeruStudio\WhatsAppCloudApi\Messages\MediaMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Message;
use KeruStudio\WhatsAppCloudApi\Webhooks\Calls\CallEvent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Groups\GroupEvent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\IncomingMessage;

arch()->preset()->php();

arch()->preset()->security();

arch('every file declares strict types')
    ->expect('KeruStudio\WhatsAppCloudApi')
    ->toUseStrictTypes();

arch('the core stays framework agnostic')
    ->expect('KeruStudio\WhatsAppCloudApi')
    ->not->toUse(['Illuminate', 'Laravel', 'Symfony']);

arch('only the factory knows about Guzzle')
    ->expect('GuzzleHttp')
    ->toOnlyBeUsedIn(Factory::class);

arch('concrete classes are final')
    ->expect('KeruStudio\WhatsAppCloudApi')
    ->classes()
    ->toBeFinal()
    ->ignoring([GraphException::class, Message::class, MediaMessage::class, InteractiveMessage::class, IncomingMessage::class, GroupEvent::class, CallEvent::class]);

arch('exceptions share a marker interface')
    ->expect('KeruStudio\WhatsAppCloudApi\Exceptions')
    ->classes()
    ->toImplement(WhatsAppException::class);

arch('production code never relies on the fakes')
    ->expect('KeruStudio\WhatsAppCloudApi\Testing')
    ->toOnlyBeUsedIn('KeruStudio\WhatsAppCloudApi\Testing');

arch('only the fakes know about PHPUnit')
    ->expect('PHPUnit')
    ->toOnlyBeUsedIn(['KeruStudio\WhatsAppCloudApi\Testing', 'KeruStudio\WhatsAppCloudApi\Tests']);

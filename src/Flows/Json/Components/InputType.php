<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components;

/**
 * What a text input accepts, which picks the phone's keyboard.
 */
enum InputType: string
{
    case Text = 'text';
    case Number = 'number';
    case Email = 'email';
    case Password = 'password';
    case Passcode = 'passcode';
    case Phone = 'phone';
}

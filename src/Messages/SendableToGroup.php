<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages;

/**
 * Marks the messages WhatsApp groups accept: text, media, and text or media templates.
 * Sending any other message to a group fails before a request is made.
 */
interface SendableToGroup {}

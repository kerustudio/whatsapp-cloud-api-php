<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

/**
 * The media in the message couldn't be uploaded, for example because of an unsupported or mismatched type (131053).
 */
final class MediaUploadFailed extends GraphException {}

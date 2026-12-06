<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json;

/**
 * The version of the protocol between a flow and its data endpoint. Setting one marks the
 * flow as endpoint-powered. Meta recommends 4.0, which improves the security of flow
 * endpoints.
 */
enum DataApiVersion: string
{
    case V3_0 = '3.0';

    case V4_0 = '4.0';
}

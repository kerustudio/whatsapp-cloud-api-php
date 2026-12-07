<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Responses\WelcomeSequences\WelcomeSequenceInfo;
use KeruStudio\WhatsAppCloudApi\WelcomeSequences\WelcomeSequence;

interface WelcomeSequencesContract
{
    public function create(string $name, WelcomeSequence $sequence): string;

    public function update(string $id, ?string $name = null, ?WelcomeSequence $sequence = null): void;

    public function retrieve(string $id): WelcomeSequenceInfo;

    /**
     * @return list<WelcomeSequenceInfo>
     */
    public function list(?int $limit = null): array;

    public function delete(string $id): void;
}

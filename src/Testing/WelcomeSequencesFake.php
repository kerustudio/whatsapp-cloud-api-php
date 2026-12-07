<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\WelcomeSequencesContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Responses\WelcomeSequences\WelcomeSequenceInfo;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\WelcomeSequences\WelcomeSequence;

/**
 * Keeps welcome message sequences in memory. A sequence marked with {@see useInAd()} is
 * refused changes and deletion with Meta's error 4027012.
 */
final class WelcomeSequencesFake implements WelcomeSequencesContract
{
    /** @var array<string, WelcomeSequenceInfo> */
    private array $sequences = [];

    private int $created = 0;

    public function create(string $name, WelcomeSequence $sequence): string
    {
        $sequence->toArray();
        $id = 'fake-sequence-'.++$this->created;
        $this->sequences[$id] = new WelcomeSequenceInfo($id, Guard::filled($name, 'welcome sequence name'), $sequence, false);

        return $id;
    }

    public function update(string $id, ?string $name = null, ?WelcomeSequence $sequence = null): void
    {
        if ($name === null && ! $sequence instanceof WelcomeSequence) {
            throw InvalidRequest::invalid('welcome sequence update', 'changes nothing');
        }

        $sequence?->toArray();
        $existing = $this->changeable($id);

        $this->sequences[$id] = new WelcomeSequenceInfo(
            $id,
            $name === null ? $existing->name : Guard::filled($name, 'welcome sequence name'),
            $sequence ?? $existing->sequence,
            false,
        );
    }

    public function retrieve(string $id): WelcomeSequenceInfo
    {
        return $this->sequences[$id] ?? throw FakeErrors::unknownObject($id);
    }

    /**
     * @return list<WelcomeSequenceInfo>
     */
    public function list(?int $limit = null): array
    {
        Guard::positive($limit, 'page size');

        return array_slice(array_values($this->sequences), 0, $limit);
    }

    public function delete(string $id): void
    {
        $this->changeable($id);

        unset($this->sequences[$id]);
    }

    /**
     * Links the sequence to an active ad.
     */
    public function useInAd(string $id): self
    {
        $sequence = $this->retrieve($id);
        $this->sequences[$id] = new WelcomeSequenceInfo($id, $sequence->name, $sequence->sequence, true);

        return $this;
    }

    private function changeable(string $id): WelcomeSequenceInfo
    {
        $sequence = $this->retrieve($id);

        if ($sequence->usedInAd) {
            throw GraphException::from([
                'message' => 'The welcome message sequence is linked to an active ad and cannot be updated or deleted.',
                'type' => 'OAuthException',
                'code' => 4027012,
            ], 400);
        }

        return $sequence;
    }
}

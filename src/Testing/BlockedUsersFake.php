<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\BlockedUsersContract;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Resources\BlockedUsers;
use KeruStudio\WhatsAppCloudApi\Responses\Blocking\BlockResult;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Support\Identities;

/**
 * Keeps the blocklist in memory, keyed the way Meta keys it: by the phone number or the
 * BSUID a user was blocked with. Every block succeeds.
 */
final class BlockedUsersFake implements BlockedUsersContract
{
    /** @var array<string, User> */
    private array $blocked = [];

    public function block(User|Bsuid|string ...$users): BlockResult
    {
        Guard::count($users, 1, BlockedUsers::MAX_USERS_PER_REQUEST, 'users');

        $succeeded = [];

        foreach ($users as $user) {
            [$key, $blocked] = $this->entry($user);
            $this->blocked[$key] = $succeeded[] = $blocked;
        }

        return new BlockResult($succeeded, []);
    }

    public function unblock(User|Bsuid|string ...$users): BlockResult
    {
        Guard::count($users, 1, BlockedUsers::MAX_USERS_PER_REQUEST, 'users');

        $succeeded = [];

        foreach ($users as $user) {
            [$key, $unblocked] = $this->entry($user);
            unset($this->blocked[$key]);
            $succeeded[] = $unblocked;
        }

        return new BlockResult($succeeded, []);
    }

    /**
     * Every blocked user on one page.
     *
     * @return Page<User>
     */
    public function list(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::positive($limit, 'page size');

        return new Page(array_values($this->blocked), null, null, false);
    }

    public function isBlocked(User|Bsuid|string $user): bool
    {
        return isset($this->blocked[$this->entry($user)[0]]);
    }

    /**
     * @return array{string, User}
     */
    private function entry(User|Bsuid|string $user): array
    {
        $reference = Identities::reference($user);

        return isset($reference['user'])
            ? [$reference['user'], User::withPhone($reference['user'])]
            : [$reference['user_id'], User::withBsuid($reference['user_id'])];
    }
}

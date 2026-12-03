<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Blocking;

use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Identities;

/**
 * The outcome of blocking or unblocking users. Meta handles each user separately, so some
 * can fail, typically because they haven't messaged you in the last 24 hours.
 */
final readonly class BlockResult
{
    /**
     * @param  list<User>  $succeeded
     * @param  list<FailedUser>  $failed
     */
    public function __construct(
        public array $succeeded,
        public array $failed,
    ) {}

    /**
     * @param  array<string, mixed>  $blockUsers  the response's `block_users` object
     * @param  string  $succeededKey  `added_users` or `removed_users`
     */
    public static function from(array $blockUsers, string $succeededKey): self
    {
        $succeeded = [];

        foreach (Data::objects($blockUsers, $succeededKey) as $user) {
            $identified = Identities::fromObject($user);

            if ($identified instanceof User) {
                $succeeded[] = $identified;
            }
        }

        return new self($succeeded, array_map(
            static fn (array $user): FailedUser => new FailedUser(Data::string($user, 'input'), ReportedError::listFrom($user)),
            Data::objects($blockUsers, 'failed_users'),
        ));
    }

    public function isComplete(): bool
    {
        return $this->failed === [];
    }
}

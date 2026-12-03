<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\BlockedUsersContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Responses\Blocking\BlockResult;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Support\Identities;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * Blocks users from contacting the business phone number. Only users who messaged you in
 * the last 24 hours can be blocked, and the blocklist holds up to 64,000 users.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/block-users
 */
final readonly class BlockedUsers implements BlockedUsersContract
{
    public const MAX_USERS_PER_REQUEST = 1000;

    /**
     * Meta's code for a bulk request in which some users failed. The response still says
     * which ones succeeded, so it is returned rather than thrown.
     */
    private const PARTIAL_FAILURE = 139100;

    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
    ) {}

    public function block(User|Bsuid|string ...$users): BlockResult
    {
        return $this->change('POST', $users, 'added_users');
    }

    public function unblock(User|Bsuid|string ...$users): BlockResult
    {
        return $this->change('DELETE', $users, 'removed_users');
    }

    /**
     * Blocked users, by the phone number or BSUID they were blocked with.
     *
     * @return Page<User>
     */
    public function list(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::positive($limit, 'page size');

        $data = $this->transporter->request(Payload::get($this->path(), Page::query($limit, $after, $before)));

        return Page::from($data, Data::objects($data, 'data'), Identities::fromObject(...));
    }

    /**
     * @param  array<array-key, User|Bsuid|string>  $users
     */
    private function change(string $method, array $users, string $succeededKey): BlockResult
    {
        Guard::count($users, 1, self::MAX_USERS_PER_REQUEST, 'users');

        $body = [
            'messaging_product' => 'whatsapp',
            'block_users' => array_values(array_map(Identities::reference(...), $users)),
        ];

        try {
            $data = $this->transporter->request(
                $method === 'POST' ? Payload::post($this->path(), $body) : Payload::delete($this->path(), body: $body),
            );
        } catch (GraphException $exception) {
            if ($exception->getCode() !== self::PARTIAL_FAILURE || Data::object($exception->response, 'block_users') === []) {
                throw $exception;
            }

            $data = $exception->response;
        }

        return BlockResult::from(Data::object($data, 'block_users'), $succeededKey);
    }

    private function path(): string
    {
        return $this->phoneNumberId.'/block_users';
    }
}

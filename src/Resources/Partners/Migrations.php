<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources\Partners;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\MigrationsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\MigrationIntent;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * Requests to move a customer's business account onto a multi-partner solution, or off one to
 * the client's app. Both are made with the customer's business token, and the customer
 * approves them in Meta Business Suite.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/support/adding-waba-to-mps
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/support/migrating-customers-off-solutions-via-meta-business-suite
 */
final readonly class Migrations implements MigrationsContract
{
    public const FIELDS = 'id,status,solution,destination_waba,waba';

    public function __construct(
        private TransporterContract $transporter,
        private string $appId,
    ) {}

    /**
     * Requests the account's move onto a solution, and returns the migration intent's ID.
     */
    public function toSolution(string $businessAccountId, string $solutionId): string
    {
        return $this->intent($businessAccountId, ['solution_id' => Guard::filled($solutionId, 'solution ID')]);
    }

    /**
     * Requests the account's move off its solution to the client's app, and returns the
     * migration intent's ID.
     */
    public function toApp(string $businessAccountId): string
    {
        return $this->intent($businessAccountId, ['app_id' => $this->appId]);
    }

    public function retrieve(string $intentId): MigrationIntent
    {
        $data = $this->transporter->request(Payload::get(Guard::filled($intentId, 'migration intent ID'), ['fields' => self::FIELDS]));

        return MigrationIntent::from($data) ?? throw UnexpectedResponse::missing('migration intent ID', $data);
    }

    /**
     * @param  array<string, string>  $destination
     */
    private function intent(string $businessAccountId, array $destination): string
    {
        $data = $this->transporter->request(Payload::post(
            Guard::filled($businessAccountId, 'business account ID').'/set_solution_migration_intent',
            $destination,
        ));

        return Data::id($data, 'id') ?? throw UnexpectedResponse::missing('migration intent ID', $data);
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Payments;

use KeruStudio\WhatsAppCloudApi\Payments\Amount;
use KeruStudio\WhatsAppCloudApi\Payments\PaymentStatus;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The payment of an order in India, from a lookup or a payment webhook: its status, the
 * gateway attempts, refunds, and the gateway fields the order details carried.
 */
final readonly class PaymentInfo
{
    /**
     * Fields a gateway echoes back from the order details: Razorpay's `notes` and
     * `receipt`, PayU's `udf1`–`udf4`, Zaakpay's `extra1`–`extra2` and BillDesk's
     * `additional_info1`–`additional_info7`.
     */
    private const GATEWAY_FIELD = '/^(notes|receipt|udf[1-4]|extra[12]|additional_info[1-7])$/';

    /**
     * @param  list<PaymentTransaction>  $transactions
     * @param  list<PaymentRefund>  $refunds  refunds reported on the payment rather than on a transaction
     * @param  array<string, mixed>  $gatewayFields
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public ?string $referenceId,
        public ?string $statusValue,
        public ?string $currency,
        public ?Amount $amount,
        public array $transactions,
        public array $refunds,
        public array $gatewayFields,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  string|null  $status  the status, when it sits outside the payment, as in webhooks
     */
    public static function from(array $data, ?string $status = null): self
    {
        $transaction = Data::object($data, 'transaction');

        return new self(
            Data::string($data, 'reference_id'),
            $status ?? Data::string($data, 'status'),
            Data::string($data, 'currency'),
            Amount::from(Data::object($data, 'amount')),
            array_map(PaymentTransaction::from(...), $transaction === [] ? Data::objects($data, 'transactions') : [$transaction]),
            array_map(PaymentRefund::from(...), Data::objects($data, 'refunds')),
            array_filter($data, static fn (string $key): bool => preg_match(self::GATEWAY_FIELD, $key) === 1, ARRAY_FILTER_USE_KEY),
            $data,
        );
    }

    /**
     * The status, or null for one Meta added after this package was released.
     */
    public function status(): ?PaymentStatus
    {
        return $this->statusValue === null ? null : PaymentStatus::tryFrom($this->statusValue);
    }

    public function isCaptured(): bool
    {
        return $this->status() === PaymentStatus::Captured;
    }

    public function successfulTransaction(): ?PaymentTransaction
    {
        foreach ($this->transactions as $transaction) {
            if ($transaction->isSuccessful()) {
                return $transaction;
            }
        }

        return null;
    }

    /**
     * Every refund, whether reported on the payment or on its transactions.
     *
     * @return list<PaymentRefund>
     */
    public function allRefunds(): array
    {
        $refunds = $this->refunds;

        foreach ($this->transactions as $transaction) {
            array_push($refunds, ...$transaction->refunds);
        }

        return $refunds;
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

use RuntimeException;

/**
 * An error returned by the Graph API. Errors worth handling on their own are thrown as
 * subclasses named after what went wrong, chosen by Meta's error code, and any other
 * error as {@see GraphError}.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/support/error-codes
 */
abstract class GraphException extends RuntimeException implements WhatsAppException
{
    private const USERNAME_CHANGE_LIMIT_SUBCODE = 2655131;

    /**
     * @param  array<string, mixed>  $error  the `error` object as Meta sent it
     */
    final public function __construct(
        string $message,
        int $code,
        public readonly ?int $subcode,
        public readonly ?string $type,
        public readonly ?string $details,
        public readonly ?string $fbtraceId,
        public readonly int $status,
        public readonly array $error,
    ) {
        parent::__construct($message, $code);
    }

    /**
     * @param  array<string, mixed>  $error
     */
    public static function from(array $error, int $status): self
    {
        $code = is_int($error['code'] ?? null) ? $error['code'] : 0;
        $subcode = is_int($error['error_subcode'] ?? null) ? $error['error_subcode'] : null;
        $data = is_array($error['error_data'] ?? null) ? $error['error_data'] : [];
        $class = self::classFor($code, $subcode);

        return new $class(
            is_string($error['message'] ?? null) ? $error['message'] : 'Unknown Graph API error',
            $code,
            $subcode,
            is_string($error['type'] ?? null) ? $error['type'] : null,
            is_string($data['details'] ?? null) ? $data['details'] : null,
            is_string($error['fbtrace_id'] ?? null) ? $error['fbtrace_id'] : null,
            $status,
            $error,
        );
    }

    /**
     * @return class-string<self>
     */
    private static function classFor(int $code, ?int $subcode): string
    {
        return match (true) {
            $code === 130429 && $subcode === self::USERNAME_CHANGE_LIMIT_SUBCODE => UsernameChangeLimitReached::class,
            $code === 190 => AccessTokenExpired::class,
            $code === 80007 => RateLimitExceeded::class,
            $code === 130429 => ThroughputExceeded::class,
            $code === 131056 => PairRateLimitExceeded::class,
            $code === 131026 => RecipientUnreachable::class,
            $code === 131047 => OutsideCustomerServiceWindow::class,
            $code === 131050 => MarketingOptedOut::class,
            $code === 131062 => BsuidRecipientNotSupported::class,
            $code === 132000, $code === 132012 => TemplateParametersMismatch::class,
            $code === 132001 => TemplateNotFound::class,
            $code === 132015, $code === 132016 => TemplatePaused::class,
            $code === 132068 => FlowBlocked::class,
            $code === 132069 => FlowThrottled::class,
            $code === 147001 => UsernameUnavailable::class,
            $code === 147005 => UsernameTransferRequired::class,
            $code === 147007 => UsernameAlreadyReserved::class,
            $code === 1752041 => DuplicateRequest::class,
            default => GraphError::class,
        };
    }
}

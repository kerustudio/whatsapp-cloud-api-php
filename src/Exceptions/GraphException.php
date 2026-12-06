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
     * Exception classes for the error codes worth handling on their own.
     *
     * @var array<int, class-string<self>>
     */
    private const CLASSES = [
        2 => ServiceUnavailable::class,
        4 => AppRateLimitExceeded::class,
        190 => AccessTokenExpired::class,
        80007 => RateLimitExceeded::class,
        130429 => ThroughputExceeded::class,
        131026 => RecipientUnreachable::class,
        131042 => PaymentMethodIssue::class,
        131047 => OutsideCustomerServiceWindow::class,
        131048 => SpamRateLimitReached::class,
        131049 => MarketingMessageNotDelivered::class,
        131050 => MarketingOptedOut::class,
        131053 => MediaUploadFailed::class,
        131016 => ServiceUnavailable::class,
        131056 => PairRateLimitExceeded::class,
        131062 => BsuidRecipientNotSupported::class,
        132000 => TemplateParametersMismatch::class,
        132001 => TemplateNotFound::class,
        132007 => TemplatePolicyViolation::class,
        132012 => TemplateParametersMismatch::class,
        132015 => TemplatePaused::class,
        132016 => TemplatePaused::class,
        132068 => FlowBlocked::class,
        132069 => FlowThrottled::class,
        133004 => ServiceUnavailable::class,
        133010 => PhoneNumberNotRegistered::class,
        138000 => CallingUnavailable::class,
        138001 => RecipientUncallable::class,
        138002 => CallRateLimitExceeded::class,
        138003 => CallInProgress::class,
        138004 => CallConnectionFailed::class,
        138005 => CallRateLimitExceeded::class,
        138006 => CallPermissionRequired::class,
        138007 => CallConnectionFailed::class,
        138009 => CallPermissionRequestLimitReached::class,
        138012 => CallLimitReached::class,
        138013 => CallingUnavailable::class,
        138014 => CallingUnavailable::class,
        138015 => CallingUnavailable::class,
        138017 => CallPermissionAlreadyGranted::class,
        138018 => CallingUnavailable::class,
        138037 => CallLimitReached::class,
        138039 => CallingUnavailable::class,
        139101 => BlocklistFull::class,
        147001 => UsernameUnavailable::class,
        147005 => UsernameTransferRequired::class,
        147007 => UsernameAlreadyReserved::class,
        1752041 => DuplicateRequest::class,
    ];

    /**
     * @param  array<string, mixed>  $error  the `error` object as Meta sent it
     * @param  array<string, mixed>  $response  the whole response, which for bulk requests
     *                                          also reports the items that succeeded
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
        public readonly array $response = [],
    ) {
        parent::__construct($message, $code);
    }

    /**
     * @param  array<string, mixed>  $error
     * @param  array<string, mixed>  $response
     */
    public static function from(array $error, int $status, array $response = []): self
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
            $response,
        );
    }

    /**
     * @return class-string<self>
     */
    private static function classFor(int $code, ?int $subcode): string
    {
        if ($code === 130429 && $subcode === self::USERNAME_CHANGE_LIMIT_SUBCODE) {
            return UsernameChangeLimitReached::class;
        }

        return self::CLASSES[$code] ?? GraphError::class;
    }
}

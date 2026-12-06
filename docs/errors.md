# Errors and exceptions

Every exception this package throws implements
`KeruStudio\WhatsAppCloudApi\Exceptions\WhatsAppException`, so one `catch` covers them all.
They fall into three groups:

- [Mistakes caught before sending](#mistakes-caught-before-sending)
- [Errors from Meta](#errors-from-meta)
- [Errors that arrive later, by webhook](#errors-that-arrive-later-by-webhook)
- [Transport and response errors](#transport-and-response-errors)
- [Retrying](#retrying)

## Mistakes caught before sending

Builders and resources check Meta's documented rules as you call them, and throw before any
request is made. These are bugs to fix in your code, not conditions to handle at runtime.

| Exception | Thrown for |
| --- | --- |
| `InvalidMessage` | A message Meta would refuse: too long, too many buttons, a missing part. |
| `UnsupportedInGroups` | A message groups don't accept, such as an interactive message. |
| `InvalidRequest` | Any other call Meta would refuse, such as a template definition breaking Meta's rules. |
| `InvalidIdentifier` | A phone number, BSUID or user that can't be read. |
| `InvalidMedia` | A file that can't be read or uploaded. |
| `InvalidConfiguration` | Settings missing for the call, such as the business account ID. |
| `InvalidWebhook` | A webhook with a wrong signature or verify token, or one that can't be read. |
| `UntrustedMediaUrl` | A download from a host that isn't Meta's, which would leak the access token. |

All of them extend PHP's `InvalidArgumentException`.

## Errors from Meta

When Meta refuses a request, a `GraphException` is thrown. The errors worth handling on
their own get their own class, chosen by Meta's error code:

```php
use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Exceptions\MarketingOptedOut;
use KeruStudio\WhatsAppCloudApi\Exceptions\OutsideCustomerServiceWindow;
use KeruStudio\WhatsAppCloudApi\Exceptions\ThroughputExceeded;
use KeruStudio\WhatsAppCloudApi\Messages\Template;
use KeruStudio\WhatsAppCloudApi\Messages\Text;

try {
    $whatsapp->messages()->send(Text::to('+16505551234')->body('Your table is ready.'));
} catch (OutsideCustomerServiceWindow) {
    $whatsapp->messages()->send(Template::to('+16505551234')->name('table_ready', 'en_US'));
} catch (MarketingOptedOut) {
    // Stop sending this user marketing messages.
} catch (ThroughputExceeded $exception) {
    // Retry with backoff.
} catch (GraphException $exception) {
    error_log("WhatsApp error {$exception->getCode()}: {$exception->getMessage()} (trace {$exception->fbtraceId})");
}
```

Every `GraphException` carries Meta's details:

| Property | Meaning |
| --- | --- |
| `getCode()`, `getMessage()` | Meta's error code and message. |
| `subcode` | Meta's `error_subcode`, when given. |
| `details` | Meta's `error_data.details`, which often says what to fix. |
| `type` | Meta's error type, such as `OAuthException`. |
| `fbtraceId` | The trace ID Meta support asks for. |
| `status` | The HTTP status code. |
| `error` | The `error` object as Meta sent it. |
| `response` | The whole response. For bulk calls it also reports the items that succeeded. |

| Exception | Meta code | Meaning |
| --- | --- | --- |
| `ServiceUnavailable` | 2, 131016, 133004 | Meta's service is temporarily down or overloaded. |
| `AppRateLimitExceeded` | 4 | The Meta app reached its API call rate limit. |
| `AccessTokenExpired` | 190 | The access token expired or was revoked. |
| `RateLimitExceeded` | 80007 | The business account reached its API rate limit. |
| `ThroughputExceeded` | 130429 | Message throughput reached. Retry with backoff. |
| `UsernameChangeLimitReached` | 130429, subcode 2655131 | The username was changed too often. |
| `RecipientUnreachable` | 131026 | The message couldn't be delivered, for example to someone not on WhatsApp. |
| `PaymentMethodIssue` | 131042 | A problem with the account's payment method. |
| `OutsideCustomerServiceWindow` | 131047 | More than 24 hours since the user last wrote. Send a template. |
| `SpamRateLimitReached` | 131048 | Fewer messages allowed after earlier ones were blocked or flagged. |
| `MarketingMessageNotDelivered` | 131049 | Meta held a marketing message back to keep engagement healthy. |
| `MarketingOptedOut` | 131050 | The user stopped marketing messages. |
| `MediaUploadFailed` | 131053 | The message's media couldn't be uploaded. |
| `PairRateLimitExceeded` | 131056 | Too many messages to the same user too quickly. |
| `BsuidRecipientNotSupported` | 131062 | The message can't go to a BSUID, such as an authentication template. |
| `TemplateParametersMismatch` | 132000, 132012 | The values don't match the template's variables. |
| `TemplateNotFound` | 132001 | The template doesn't exist in that language, or isn't approved. |
| `TemplatePolicyViolation` | 132007 | The template breaks a WhatsApp policy. |
| `TemplatePaused` | 132015, 132016 | The template was paused for low quality. |
| `FlowBlocked`, `FlowThrottled` | 132068, 132069 | The flow is blocked or throttled because of its endpoint's health. |
| `PhoneNumberNotRegistered` | 133010 | The business phone number isn't registered. |
| `CallingUnavailable` | 138000, 138013–138015, 138018, 138039 | Calling isn't on, is paused, or can't be turned on for the number. |
| `RecipientUncallable` | 138001 | The user can't receive calls. |
| `CallRateLimitExceeded` | 138002, 138005 | Too many calls at once or in a short time. Retry with backoff. |
| `CallInProgress` | 138003 | A call with the user is already going on. |
| `CallConnectionFailed` | 138004, 138007 | The call couldn't connect. Retry, and check the session you sent. |
| `CallPermissionRequired` | 138006 | The user hasn't given permission to be called. |
| `CallPermissionRequestLimitReached` | 138009 | The user was asked for call permission as often as allowed for now. |
| `CallLimitReached` | 138012, 138037 | The number placed as many calls as it may in 24 hours. |
| `CallPermissionAlreadyGranted` | 138017 | The user already gave permanent permission. |
| `BlocklistFull` | 139101 | The blocklist holds its 64,000 users. |
| `UsernameUnavailable` | 147001 | The username is taken or not allowed. |
| `UsernameTransferRequired` | 147005 | Another of your numbers uses the username; request it with `transfer: true`. |
| `UsernameAlreadyReserved` | 147007 | The number already has another reserved username. |
| `DuplicateRequest` | 1752041 | Meta rejected the request as a duplicate. |
| `GraphError` | any other | Check the code against Meta's error codes. |

Bulk calls that partly fail, such as blocking several users or approving join requests,
don't throw: their results list what succeeded and what failed.

## Errors that arrive later, by webhook

Meta accepting a message only means it was queued. Delivery failures arrive later as a
`failed` status, with the errors Meta reports. `toException()` turns each into the exception
the same error would have thrown, so one error-handling path serves both:

```php
use KeruStudio\WhatsAppCloudApi\Webhooks\Webhook;

foreach (Webhook::parse($rawBody)->statuses() as $status) {
    foreach ($status->errors as $error) {
        $exception = $error->toException();

        if ($exception instanceof MarketingOptedOut) {
            // Stop sending this user marketing messages.
        }
    }
}
```

`$notification->errors()` lists errors Meta reports for the whole app or account rather
than one message.

## Transport and response errors

| Exception | Thrown when |
| --- | --- |
| `TransporterException` | The request got no answer: a network failure, timeout or refused connection. |
| `UnexpectedResponse` | Meta answered with something that can't be read, or without a field the call needs. |
| `MediaIntegrityFailure` | A downloaded file doesn't match the hash Meta reported. |

## Retrying

The package doesn't retry on its own, since whether a retry is safe depends on your
application. The errors a later retry can get past implement
`KeruStudio\WhatsAppCloudApi\Exceptions\Retryable`: `ThroughputExceeded`,
`RateLimitExceeded`, `AppRateLimitExceeded`, `PairRateLimitExceeded`, `ServiceUnavailable`,
`CallRateLimitExceeded`, `CallInProgress`, `CallConnectionFailed` and `TransporterException`.

```php
use KeruStudio\WhatsAppCloudApi\Exceptions\Retryable;

try {
    $whatsapp->messages()->send(Text::to('+16505551234')->body('Your table is ready.'));
} catch (Retryable $exception) {
    // Send it again later, with backoff.
}
```

A send that timed out may still have reached Meta, so a retry can deliver the message twice;
check the status webhooks first when duplicates matter. Don't retry the other errors
unchanged: they need a different message, a template, or a fix on your side.
`MarketingMessageNotDelivered` isn't marked: Meta asks you to wait at least 24 hours, and
says a retry doesn't guarantee delivery.

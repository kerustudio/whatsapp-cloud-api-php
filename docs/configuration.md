# Client setup and API versions

- [Creating a client](#creating-a-client)
- [What each setting unlocks](#what-each-setting-unlocks)
- [API versions](#api-versions)
- [HTTP clients](#http-clients)
- [Several phone numbers](#several-phone-numbers)
- [Using the client in your application](#using-the-client-in-your-application)

## Creating a client

`WhatsApp::client()` covers the common case: an access token and the phone number you send
from, with Guzzle for HTTP.

```php
use KeruStudio\WhatsAppCloudApi\WhatsApp;

$whatsapp = WhatsApp::client($accessToken, $phoneNumberId, $businessAccountId);
```

For anything else, build one with the factory. Every `with…` method returns a new factory,
so a configured factory can be shared and extended.

```php
$whatsapp = WhatsApp::factory()
    ->withAccessToken($accessToken)
    ->withPhoneNumberId($phoneNumberId)
    ->withBusinessAccountId($businessAccountId)
    ->withAppId($appId)
    ->withApiVersion('v27.0')
    ->withHttpHeader('X-Request-Source', 'billing')
    ->make();
```

Use a system user access token: the dashboard's temporary token expires in 24 hours, and
user tokens every few hours. Keep the token and app
secret in your configuration or a secret store, never in code. `make()` throws
`InvalidConfiguration` when the access token or phone number ID is missing.

## What each setting unlocks

| Setting | Needed for |
| --- | --- |
| Access token, phone number ID | Everything: messages, media, groups, the phone number's settings, payments. |
| Business account ID (`withBusinessAccountId()`) | Templates, flows, the account's phone number list and payment configurations. |
| App ID (`withAppId()`) | Resumable uploads, which give the handles template media headers and profile pictures need. |

Calling a resource without the ID it needs throws `InvalidConfiguration`, naming the
setting to add. All three IDs are in your app's WhatsApp settings in the Meta developer
dashboard.

Tech Providers and Solution Partners also have a partner client, made with
`WhatsApp::partner()` or the factory's `makePartner()`. It takes the app's secret
(`withAppSecret()`) and the business portfolio's ID (`withBusinessId()`) instead of a phone
number. See [Tech Providers and Solution Partners](partners.md).

## API versions

The client talks to Graph API **v27.0** unless you choose another version with
`withApiVersion()`, which takes the form `v27.0`. Every request uses the same version.

Formats are checked against v27.0. Choosing an older version keeps working for everything
that version supports; features Meta added later may be refused by Meta. To try a newer
version before this package supports it, set it with `withApiVersion()`.

Flow JSON has versions of its own, chosen on the definition:
see [Flows](flows.md#building-flow-json).

## HTTP clients

Guzzle is used when it is installed, with a 30-second timeout and a 10-second connection
timeout. Any other [PSR-18](https://www.php-fig.org/psr/psr-18/) client works, given with
its PSR-17 request and stream factories:

```php
$whatsapp = WhatsApp::factory()
    ->withAccessToken($accessToken)
    ->withPhoneNumberId($phoneNumberId)
    ->withHttpClient($psr18Client, $requestFactory, $streamFactory)
    ->make();
```

To change Guzzle's timeouts or add a proxy, pass your own Guzzle client the same way; the
factories default to Guzzle's when it is installed. `withBaseUri()` points the client at
another host, such as a mock server in integration tests.

## Several phone numbers

A client sends from one phone number. Make one per number, from a shared factory:

```php
$factory = WhatsApp::factory()
    ->withAccessToken($accessToken)
    ->withBusinessAccountId($businessAccountId);

$sales = $factory->withPhoneNumberId($salesNumberId)->make();
$support = $factory->withPhoneNumberId($supportNumberId)->make();

foreach ($sales->phoneNumbers()->list()->items as $number) {
    echo "{$number->id}: {$number->displayPhoneNumber}\n";
}
```

`phoneNumbers()` lists every number on the business account, and `phoneNumberId()` says
which one a client sends from.

## Using the client in your application

Create the client once and share it, for example from your container. Type-hint
`KeruStudio\WhatsAppCloudApi\Contracts\ClientContract` rather than `Client`, so tests can
pass a `ClientFake`; see [Testing](testing.md). Each resource has its own contract too, such
as `Contracts\Resources\TemplatesContract`, for classes that only need one part.

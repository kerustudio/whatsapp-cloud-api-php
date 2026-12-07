<?php

declare(strict_types=1);

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use KeruStudio\WhatsAppCloudApi\Exceptions\AccessTokenExpired;
use KeruStudio\WhatsAppCloudApi\Exceptions\AppRateLimitExceeded;
use KeruStudio\WhatsAppCloudApi\Exceptions\BsuidRecipientNotSupported;
use KeruStudio\WhatsAppCloudApi\Exceptions\GraphError;
use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Exceptions\OutsideCustomerServiceWindow;
use KeruStudio\WhatsAppCloudApi\Exceptions\PairRateLimitExceeded;
use KeruStudio\WhatsAppCloudApi\Exceptions\PhoneNumberNotRegistered;
use KeruStudio\WhatsAppCloudApi\Exceptions\Retryable;
use KeruStudio\WhatsAppCloudApi\Exceptions\ServiceUnavailable;
use KeruStudio\WhatsAppCloudApi\Exceptions\SpamRateLimitReached;
use KeruStudio\WhatsAppCloudApi\Exceptions\TemplatePaused;
use KeruStudio\WhatsAppCloudApi\Exceptions\ThroughputExceeded;
use KeruStudio\WhatsAppCloudApi\Exceptions\TransporterException;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Exceptions\UsernameChangeLimitReached;
use KeruStudio\WhatsAppCloudApi\Messages\Text;

it('throws a named exception for errors worth handling', function (int $code, ?int $subcode, string $exception): void {
    [$client] = fakeGraph([graphJson(graphError($code, subcode: $subcode), 400)]);

    expect(fn () => $client->messages()->send(Text::to('16505551234')->body('Hi')))->toThrow($exception);
})->with([
    'expired token' => [190, 463, AccessTokenExpired::class],
    'outside the 24 hour window' => [131047, null, OutsideCustomerServiceWindow::class],
    'throughput' => [130429, null, ThroughputExceeded::class],
    'username change limit' => [130429, 2655131, UsernameChangeLimitReached::class],
    'pair rate limit' => [131056, null, PairRateLimitExceeded::class],
    'bsuid not supported' => [131062, null, BsuidRecipientNotSupported::class],
    'template paused' => [132016, null, TemplatePaused::class],
    'spam rate limit' => [131048, null, SpamRateLimitReached::class],
    'number not registered' => [133010, null, PhoneNumberNotRegistered::class],
    'service down' => [2, null, ServiceUnavailable::class],
    'service temporarily unavailable' => [131016, null, ServiceUnavailable::class],
    'server temporarily unavailable' => [133004, null, ServiceUnavailable::class],
    'app rate limit' => [4, null, AppRateLimitExceeded::class],
]);

it('marks the errors a later retry can get past', function (int $code, ?int $subcode, bool $retryable): void {
    $exception = GraphException::from(['code' => $code, 'error_subcode' => $subcode, 'message' => 'Error'], 400);

    expect($exception instanceof Retryable)->toBe($retryable);
})->with([
    'throughput' => [130429, null, true],
    'business account rate limit' => [80007, null, true],
    'app rate limit' => [4, null, true],
    'pair rate limit' => [131056, null, true],
    'service unavailable' => [131016, null, true],
    'username change limit' => [130429, 2655131, false],
    'outside the 24 hour window' => [131047, null, false],
    'marketing message held back' => [131049, null, false],
    'unknown code' => [100, null, false],
]);

it('marks network failures as retryable', function (): void {
    expect(new TransporterException(new ConnectException('Timed out', new Request('POST', 'https://graph.facebook.com'))))
        ->toBeInstanceOf(Retryable::class);
});

it('keeps every detail Meta sent with the error', function (): void {
    [$client] = fakeGraph([graphJson(graphError(131047, 'Re-engagement message'), 400)]);

    try {
        $client->messages()->send(Text::to('16505551234')->body('Hi'));
        $this->fail('No exception was thrown.');
    } catch (GraphException $exception) {
        expect($exception->getMessage())->toBe('Re-engagement message')
            ->and($exception->getCode())->toBe(131047)
            ->and($exception->details)->toBe('More detail')
            ->and($exception->fbtraceId)->toBe('Az8or2yhqkZfEZ-_4Qn_Bam')
            ->and($exception->status)->toBe(400)
            ->and($exception->type)->toBe('OAuthException');
    }
});

it('falls back to GraphError for other codes', function (): void {
    [$client] = fakeGraph([graphJson(graphError(100, 'Invalid parameter'), 400)]);

    expect(fn () => $client->messages()->send(Text::to('16505551234')->body('Hi')))
        ->toThrow(GraphError::class, 'Invalid parameter');
});

it('wraps network failures', function (): void {
    [$client] = fakeGraph([new ConnectException('Connection refused', new Request('POST', 'https://graph.facebook.com'))]);

    expect(fn () => $client->messages()->send(Text::to('16505551234')->body('Hi')))->toThrow(TransporterException::class, 'Connection refused');
});

it('reads a bare list of objects as Graph\'s data list', function (): void {
    [$client] = fakeGraph([graphJson([['sequence_id' => '4362', 'name' => 'Basic Triage', 'is_used_in_ad' => false]])]);

    expect($client->welcomeSequences()->list()[0]->name)->toBe('Basic Triage');
});

it('rejects responses that are not JSON objects', function (Response $response): void {
    [$client] = fakeGraph([$response]);

    expect(fn () => $client->messages()->send(Text::to('16505551234')->body('Hi')))->toThrow(UnexpectedResponse::class);
})->with([
    'html' => [new Response(502, [], '<html>Bad gateway</html>')],
    'a list' => [new Response(200, [], '[1, 2]')],
    'an error without an error object' => [new Response(500, [], '{}')],
]);

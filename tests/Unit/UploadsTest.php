<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\NoSeekStream;
use GuzzleHttp\Psr7\Utils;
use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidConfiguration;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMedia;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Media\MediaFile;
use KeruStudio\WhatsAppCloudApi\Resources\Uploads;
use KeruStudio\WhatsAppCloudApi\Testing\ClientFake;
use KeruStudio\WhatsAppCloudApi\WhatsApp;

it('needs the Meta app ID', function (): void {
    expect(fn (): Uploads => WhatsApp::client('token', '106540352242922')->uploads())
        ->toThrow(InvalidConfiguration::class, 'withAppId');
});

it('starts a session and sends the file as Meta documents', function (): void {
    [$client, $graph] = fakeGraph([
        graphJson(['id' => 'upload:MTphdHRhY2htZW50']),
        graphJson(['h' => '2:c2FtcGxl...']),
    ]);

    $handle = $client->uploads()->upload(MediaFile::fromContents('%PDF-1.4 sample', 'menu.pdf'));

    parse_str($graph->request()->getUri()->getQuery(), $query);
    $transfer = $graph->request(1);

    expect($handle)->toBe('2:c2FtcGxl...')
        ->and($graph->request()->getMethod())->toBe('POST')
        ->and($graph->request()->getUri()->getPath())->toBe('/v27.0/530117429394781/uploads')
        ->and($query)->toBe(['file_name' => 'menu.pdf', 'file_length' => '15', 'file_type' => 'application/pdf'])
        ->and((string) $graph->request()->getBody())->toBe('')
        ->and($graph->request()->getHeaderLine('Authorization'))->toBe('Bearer test-token')
        ->and($transfer->getMethod())->toBe('POST')
        ->and($transfer->getUri()->getPath())->toBe('/v27.0/upload:MTphdHRhY2htZW50')
        ->and($transfer->getHeaderLine('Authorization'))->toBe('OAuth test-token')
        ->and($transfer->getHeaderLine('file_offset'))->toBe('0')
        ->and($transfer->getHeaderLine('Content-Type'))->toBe('application/octet-stream')
        ->and((string) $transfer->getBody())->toBe('%PDF-1.4 sample');
});

it('resumes from the offset Meta reports, sending only the rest', function (): void {
    [$client, $graph] = fakeGraph([
        graphJson(['id' => 'upload:MTphdHRhY2htZW50', 'file_offset' => '4']),
        graphJson(['h' => '4::aW...']),
    ]);

    $handle = $client->uploads()->resume('upload:MTphdHRhY2htZW50', MediaFile::fromContents('0123456789', 'photo.jpg'));

    expect($handle)->toBe('4::aW...')
        ->and($graph->request()->getMethod())->toBe('GET')
        ->and($graph->request()->getHeaderLine('Authorization'))->toBe('OAuth test-token')
        ->and($graph->request(1)->getHeaderLine('file_offset'))->toBe('4')
        ->and((string) $graph->request(1)->getBody())->toBe('456789');
});

it('measures files from disk and from streams', function (): void {
    $path = tempnam(sys_get_temp_dir(), 'wa').'.png';
    file_put_contents($path, str_repeat('x', 2048));

    try {
        expect(MediaFile::fromPath($path)->size())->toBe(2048)
            ->and(MediaFile::fromContents('abc', 'a.png')->size())->toBe(3)
            ->and(MediaFile::fromStream(new NoSeekStream(Utils::streamFor('abcd')), 'a.png')->size())->toBe(4);
    } finally {
        unlink($path);
    }
});

it('refuses what the Resumable Upload API does not take', function (): void {
    [$client] = fakeGraph([graphJson(['id' => 'not-a-session']), graphJson(['id' => 'upload:1'])]);

    expect(fn () => $client->uploads()->start(MediaFile::fromContents('a', 'a.mp3')))->toThrow(InvalidMedia::class, 'not [audio/mpeg]')
        ->and(fn () => $client->uploads()->start(MediaFile::fromContents('a', 'a.png')))->toThrow(UnexpectedResponse::class)
        ->and(fn () => $client->uploads()->transfer('1234', MediaFile::fromContents('a', 'a.png')))->toThrow(InvalidRequest::class, 'upload:<id>')
        ->and(fn () => $client->uploads()->transfer('upload:1', MediaFile::fromContents('a', 'a.png'), 2))->toThrow(InvalidRequest::class, 'between 0 and 1');
});

it('fakes uploads with handles', function (): void {
    $fake = new ClientFake;
    $file = MediaFile::fromContents('a', 'banner.png');

    $handle = $fake->uploads()->upload($file);
    $session = $fake->uploads()->start($file);

    expect($handle)->toBe('fake-handle-1')
        ->and($fake->uploads()->resume($session, $file))->toBe('fake-handle-2')
        ->and(fn (): int => $fake->uploads()->offset('upload:missing'))->toThrow(GraphException::class)
        ->and(fn (): string => $fake->uploads()->start(MediaFile::fromContents('a', 'a.mp3')))->toThrow(InvalidMedia::class);

    $fake->uploads()->assertUploaded(fn (MediaFile $uploaded): bool => $uploaded->filename === 'banner.png');
});

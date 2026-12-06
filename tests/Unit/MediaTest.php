<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Utils;
use KeruStudio\WhatsAppCloudApi\Exceptions\AccessTokenExpired;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMedia;
use KeruStudio\WhatsAppCloudApi\Exceptions\MediaIntegrityFailure;
use KeruStudio\WhatsAppCloudApi\Exceptions\MediaUploadFailed;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Exceptions\UntrustedMediaUrl;
use KeruStudio\WhatsAppCloudApi\Media\Media;
use KeruStudio\WhatsAppCloudApi\Media\MediaFile;
use KeruStudio\WhatsAppCloudApi\Messages\Image;
use KeruStudio\WhatsAppCloudApi\Responses\Media\MediaInfo;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\ReceivedMedia;

const MEDIA_URL = 'https://lookaside.fbsbx.com/whatsapp_business/attachments/?mid=1037543291543636&ext=1717082407';

/**
 * @return array<string, mixed>
 */
function mediaInfo(string $contents = 'jpeg-bytes', string $encoding = 'hex'): array
{
    $digest = hash('sha256', $contents, true);

    return [
        'messaging_product' => 'whatsapp',
        'url' => MEDIA_URL,
        'mime_type' => 'image/jpeg',
        'sha256' => $encoding === 'hex' ? bin2hex($digest) : base64_encode($digest),
        'file_size' => '10',
        'id' => '1037543291543636',
    ];
}

it('uploads a file as multipart form data and returns it ready to send', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['id' => '1037543291543636'])]);
    $path = tempnam(sys_get_temp_dir(), 'wa').'.png';
    file_put_contents($path, 'png-bytes');

    $media = $client->media()->upload(MediaFile::fromPath($path));
    unlink($path);

    $request = $graph->request();
    $body = (string) $request->getBody();
    $boundary = explode('boundary=', $request->getHeaderLine('Content-Type'))[1];

    expect((string) $request->getUri())->toBe('https://graph.facebook.com/v27.0/106540352242922/media')
        ->and($request->getHeaderLine('Content-Type'))->toStartWith('multipart/form-data; boundary=')
        ->and($body)->toContain("--{$boundary}\r\nContent-Disposition: form-data; name=\"messaging_product\"\r\n\r\nwhatsapp\r\n")
        ->and($body)->toContain("Content-Disposition: form-data; name=\"type\"\r\n\r\nimage/png\r\n")
        ->and($body)->toContain('name="file"; filename="'.basename($path)."\"\r\nContent-Type: image/png\r\n\r\npng-bytes\r\n")
        ->and($body)->toEndWith("--{$boundary}--\r\n")
        ->and(Image::to('16505551234')->media($media)->toArray()['image'])->toBe(['id' => '1037543291543636']);
});

it('uploads contents and streams', function (MediaFile $file, string $expected): void {
    [$client, $graph] = fakeGraph([graphJson(['id' => '1'])]);

    $client->media()->upload($file);

    expect((string) $graph->request()->getBody())->toContain($expected);
})->with([
    'contents' => [MediaFile::fromContents('%PDF-1.7', 'invoice.pdf'), "filename=\"invoice.pdf\"\r\nContent-Type: application/pdf\r\n\r\n%PDF-1.7\r\n"],
    'stream' => [MediaFile::fromStream(Utils::streamFor('ogg-bytes'), 'note.ogg'), "Content-Type: audio/ogg\r\n\r\nogg-bytes\r\n"],
    'explicit type' => [MediaFile::fromContents('bytes', 'clip', 'video/mp4'), "filename=\"clip\"\r\nContent-Type: video/mp4\r\n"],
]);

it('keeps quotes and line breaks out of the filename header', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['id' => '1'])]);

    $client->media()->upload(MediaFile::fromContents('x', "evil\"\r\nX-Injected: 1.pdf"));

    expect((string) $graph->request()->getBody())->toContain('filename="evil\"X-Injected: 1.pdf"');
});

it('refuses files WhatsApp would reject', function (Closure $file, string $message): void {
    expect($file)->toThrow(InvalidMedia::class, $message);
})->with([
    'missing file' => [fn (): MediaFile => MediaFile::fromPath('/nowhere/photo.jpg'), 'not a readable file'],
    'unknown extension' => [fn (): MediaFile => MediaFile::fromContents('x', 'archive.zip'), "can't be told"],
    'unsupported type' => [fn (): MediaFile => MediaFile::fromContents('x', 'clip.mov', 'video/quicktime'), "doesn't accept [video/quicktime]"],
]);

it('reports a failed upload', function (): void {
    [$client] = fakeGraph([graphJson(graphError(131053, 'Media upload error'), 400)]);

    expect(fn () => $client->media()->upload(MediaFile::fromContents('x', 'a.jpg')))->toThrow(MediaUploadFailed::class);
});

it('treats an upload without an ID as unexpected', function (): void {
    [$client] = fakeGraph([graphJson(['success' => true])]);

    expect(fn () => $client->media()->upload(MediaFile::fromContents('x', 'a.jpg')))->toThrow(UnexpectedResponse::class, 'no media ID');
});

it('retrieves media info scoped to the phone number', function (): void {
    [$client, $graph] = fakeGraph([graphJson(mediaInfo())]);

    $info = $client->media()->retrieve('1037543291543636');

    expect((string) $graph->request()->getUri())->toBe('https://graph.facebook.com/v27.0/1037543291543636?phone_number_id=106540352242922')
        ->and($info->url)->toBe(MEDIA_URL)
        ->and($info->mimeType)->toBe('image/jpeg')
        ->and($info->fileSize)->toBe(10);
});

it('deletes media scoped to the phone number', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['success' => true])]);

    $client->media()->delete('1037543291543636');

    expect($graph->request()->getMethod())->toBe('DELETE')
        ->and($graph->request()->getUri()->getQuery())->toBe('phone_number_id=106540352242922');
});

it('downloads media by ID with the access token and checks its hash', function (string $encoding): void {
    [$client, $graph] = fakeGraph([graphJson(mediaInfo('jpeg-bytes', $encoding)), new Response(200, ['Content-Type' => 'image/jpeg'], 'jpeg-bytes')]);

    $download = $client->media()->download('1037543291543636');

    expect($download->contents())->toBe('jpeg-bytes')
        ->and($download->mimeType)->toBe('image/jpeg')
        ->and((string) $graph->request(1)->getUri())->toBe(MEDIA_URL)
        ->and($graph->request(1)->getHeaderLine('Authorization'))->toBe('Bearer test-token');
})->with(['hex', 'base64']);

it('downloads media from a webhook by its ID, or by its URL when it has none', function (): void {
    [$client, $graph] = fakeGraph([
        graphJson(mediaInfo('jpeg-bytes')),
        new Response(200, ['Content-Type' => 'image/jpeg'], 'jpeg-bytes'),
        new Response(200, ['Content-Type' => 'image/jpeg'], 'jpeg-bytes'),
    ]);

    $client->media()->download(new ReceivedMedia('1037543291543636', MEDIA_URL, 'image/jpeg', null, null));
    $client->media()->download(new ReceivedMedia(null, MEDIA_URL, 'image/jpeg', null, null));

    expect($graph->request(0)->getUri()->getPath())->toEndWith('/1037543291543636')
        ->and((string) $graph->request(2)->getUri())->toBe(MEDIA_URL);
});

it('refuses webhook media with neither an ID nor a URL', function (): void {
    [$client] = fakeGraph([]);

    expect(fn () => $client->media()->download(new ReceivedMedia(null, null, 'image/jpeg', null, null)))
        ->toThrow(UnexpectedResponse::class, 'no media ID');
});

it('saves downloads to disk', function (): void {
    [$client] = fakeGraph([new Response(200, ['Content-Type' => 'image/jpeg'], 'jpeg-bytes')]);
    $path = tempnam(sys_get_temp_dir(), 'wa');

    $client->media()->download(MediaInfo::from(mediaInfo()))->saveTo($path);

    expect(file_get_contents($path))->toBe('jpeg-bytes');
    unlink($path);
});

it('rejects and removes downloads that fail the hash check', function (): void {
    [$client] = fakeGraph([new Response(200, [], 'tampered'), new Response(200, [], 'tampered')]);
    $path = tempnam(sys_get_temp_dir(), 'wa');

    expect(fn () => $client->media()->download(MediaInfo::from(mediaInfo()))->contents())->toThrow(MediaIntegrityFailure::class)
        ->and(fn () => $client->media()->download(MediaInfo::from(mediaInfo()))->saveTo($path))->toThrow(MediaIntegrityFailure::class)
        ->and(file_exists($path))->toBeFalse();
});

it('never sends the access token outside Meta', function (string $url): void {
    [$client, $graph] = fakeGraph([]);

    expect(fn () => $client->media()->download($url))->toThrow(UntrustedMediaUrl::class)
        ->and($graph->history)->toBeEmpty();
})->with([
    'another host' => ['https://evil.example.com/media.jpg'],
    'lookalike host' => ['https://lookaside.fbsbx.com.evil.example/media.jpg'],
    'suffix without a dot' => ['https://notfbsbx.com/media.jpg'],
    'plain http' => ['http://lookaside.fbsbx.com/media.jpg'],
]);

it('reports an expired media URL', function (): void {
    [$client] = fakeGraph([new Response(404, [], 'Not Found')]);

    expect(fn () => $client->media()->download(MEDIA_URL))->toThrow(UnexpectedResponse::class, 'HTTP 404');
});

it('accepts media by URL only over http or https', function (): void {
    expect(Media::url('https://example.com/a.jpg')->toArray())->toBe(['link' => 'https://example.com/a.jpg']);
});

it('reports Graph API errors from a download', function (): void {
    [$client] = fakeGraph([graphJson(graphError(190, 'Token expired'), 401)]);

    expect(fn () => $client->media()->download(MEDIA_URL))->toThrow(AccessTokenExpired::class);
});

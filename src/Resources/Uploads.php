<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\UploadsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMedia;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Media\MediaFile;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;
use RuntimeException;

/**
 * Meta's Resumable Upload API, which turns a file into the handle that template media
 * headers and the business profile picture ask for. These handles are not media IDs: send
 * messages with the media resource instead.
 *
 * @see https://developers.facebook.com/docs/graph-api/guides/upload
 */
final readonly class Uploads implements UploadsContract
{
    /**
     * The MIME types the Resumable Upload API documents.
     */
    public const SUPPORTED_TYPES = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png', 'video/mp4'];

    public function __construct(
        private TransporterContract $transporter,
        private string $appId,
    ) {}

    /**
     * Uploads the whole file and returns its handle, such as `4::aW...`.
     */
    public function upload(MediaFile $file): string
    {
        return $this->transfer($this->start($file), $file);
    }

    /**
     * Opens an upload session for the file and returns its ID, `upload:<id>`, which also
     * resumes an interrupted transfer.
     */
    public function start(MediaFile $file): string
    {
        if (! in_array($file->mimeType, self::SUPPORTED_TYPES, true)) {
            throw InvalidMedia::notResumable($file->mimeType, self::SUPPORTED_TYPES);
        }

        $data = $this->transporter->request(Payload::post($this->appId.'/uploads', query: [
            'file_name' => $file->filename,
            'file_length' => $file->size(),
            'file_type' => $file->mimeType,
        ]));

        $id = Data::string($data, 'id');

        return $id !== null && str_starts_with($id, 'upload:') ? $id : throw UnexpectedResponse::missing('upload session ID', $data);
    }

    /**
     * Sends the file from the byte offset on and returns its handle.
     */
    public function transfer(string $sessionId, MediaFile $file, int $offset = 0): string
    {
        $size = $file->size();

        if ($offset < 0 || $offset > $size) {
            throw InvalidRequest::outOfRange('file offset', $offset, 0, $size);
        }

        $data = $this->transporter->request(
            Payload::binary($this->session($sessionId), $this->streamFrom($file, $offset), ['file_offset' => (string) $offset])
                ->withAuthorizationScheme(Payload::OAUTH),
        );

        return Data::string($data, 'h') ?? throw UnexpectedResponse::missing('upload handle', $data);
    }

    /**
     * How many bytes of the file Meta has received in the session.
     */
    public function offset(string $sessionId): int
    {
        $data = $this->transporter->request(Payload::get($this->session($sessionId))->withAuthorizationScheme(Payload::OAUTH));

        return Data::int($data, 'file_offset') ?? throw UnexpectedResponse::missing('file offset', $data);
    }

    /**
     * Sends the rest of an interrupted upload and returns the file's handle.
     */
    public function resume(string $sessionId, MediaFile $file): string
    {
        return $this->transfer($sessionId, $file, $this->offset($sessionId));
    }

    private function session(string $sessionId): string
    {
        if (preg_match('/^upload:\S+$/', $sessionId) !== 1) {
            throw InvalidRequest::invalid("upload session ID [{$sessionId}]", 'must be the upload:<id> that start() returned');
        }

        return $sessionId;
    }

    /**
     * A stream holding the file's bytes from the offset on, since HTTP clients rewind
     * request bodies before sending them.
     *
     * @return resource
     */
    private function streamFrom(MediaFile $file, int $offset)
    {
        $whole = $this->temporaryStream();

        try {
            $file->copyTo($whole);
            fseek($whole, $offset);

            $rest = $this->temporaryStream();
            stream_copy_to_stream($whole, $rest);
            rewind($rest);

            return $rest;
        } finally {
            fclose($whole);
        }
    }

    /**
     * @return resource
     */
    private function temporaryStream()
    {
        $stream = fopen('php://temp', 'r+b');

        if ($stream === false) {
            throw new RuntimeException('Could not open a temporary stream for the upload.');
        }

        return $stream;
    }
}

<?php

namespace Sandip\FileAccess\Native;

use InvalidArgumentException;

class PendingFileSave
{
    protected ?string $id = null;

    protected string $mimeType = 'application/octet-stream';

    protected bool $started = false;

    public function __construct(
        protected string $fileName,
        protected string $content,
    ) {
        if (trim($fileName) === '') {
            throw new InvalidArgumentException('A file name is required.');
        }
    }

    public function mimeType(string $mimeType): self
    {
        $this->mimeType = $mimeType;

        return $this;
    }

    public function id(string $id): self
    {
        $this->id = $id;

        return $this;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    /**
     * Present the native "save file" picker. Returns true once the request
     * reached the native bridge — not that the file has been written yet.
     * The real outcome arrives later via the FileSaved / SaveCancelled event.
     */
    public function save(): bool
    {
        if ($this->started) {
            return false;
        }

        $this->started = true;

        if (!function_exists('nativephp_call')) {
            return false;
        }

        $result = nativephp_call('FileAccess.Save', json_encode([
            'fileName' => $this->fileName,
            'mimeType' => $this->mimeType,
            'contentBase64' => base64_encode($this->content),
            'id' => $this->id,
        ]));

        if (!$result) {
            return false;
        }

        $decoded = json_decode($result, true);

        return !(isset($decoded['status']) && $decoded['status'] === 'error');
    }

    /**
     * Automatically saves on destruction if save() was never called explicitly.
     */
    public function __destruct()
    {
        if (!$this->started) {
            $this->save();
        }
    }
}

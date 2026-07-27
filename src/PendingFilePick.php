<?php

namespace Sandip\FileAccess\Native;

use InvalidArgumentException;

class PendingFilePick
{
    protected ?string $id = null;

    protected array $mimeTypes = ['*/*'];

    protected bool $started = false;

    public function mimeTypes(array $mimeTypes): self
    {
        if ($mimeTypes === []) {
            throw new InvalidArgumentException('At least one MIME type must be specified.');
        }

        $this->mimeTypes = array_values(array_unique($mimeTypes));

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

    public function pick(): bool
    {
        if ($this->started) {
            return false;
        }

        $this->started = true;

        if (!function_exists('nativephp_call')) {
            return false;
        }

        $result = nativephp_call('FileAccess.Pick', json_encode([
            'mimeTypes' => $this->mimeTypes,
            'id' => $this->id,
        ]));

        if (!$result) {
            return false;
        }

        $decoded = json_decode($result, true);

        return !(isset($decoded['status']) && $decoded['status'] === 'error');
    }

    public function __destruct()
    {
        if (!$this->started) {
            $this->pick();
        }
    }
}

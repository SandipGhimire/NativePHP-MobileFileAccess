<?php

namespace Sandip\FileAccess\Native\Events\FileAccess;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class FilePicked
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public string $fileName,
        public string $mimeType,
        public int $size,
        public string $contentBase64,
        public ?string $id = null,
    ) {}
}

<?php

namespace Sandip\FileAccess\Native\Events\FileAccess;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class FileSaved
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public string $fileName,
        public int $size,
        public ?string $id = null,
    ) {}
}

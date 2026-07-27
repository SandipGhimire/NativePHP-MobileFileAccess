<?php

namespace Sandip\FileAccess\Native\Events\FileAccess;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SaveCancelled
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public ?string $reason = null,
        public ?string $id = null,
    ) {}
}

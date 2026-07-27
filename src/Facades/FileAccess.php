<?php

namespace Sandip\FileAccess\Native\Facades;

use Illuminate\Support\Facades\Facade;

class FileAccess extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Sandip\FileAccess\Native\FileAccess::class;
    }
}

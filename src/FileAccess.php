<?php

namespace Sandip\FileAccess\Native;

class FileAccess
{
    public function save(string $fileName, string $content): PendingFileSave
    {
        return new PendingFileSave($fileName, $content);
    }

    public function pick(): PendingFilePick
    {
        return new PendingFilePick;
    }
}

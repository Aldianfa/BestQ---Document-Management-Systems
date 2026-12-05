<?php

namespace App\Enums;

enum FolderType: string
{
    case Standard = 'standard';
    case Custom = 'custom';

    /**
     * Get label for display.
     */
    public function label(): string
    {
        return match ($this) {
            self::Standard => 'Standar ISO',
            self::Custom => 'Folder Kustom',
        };
    }
}

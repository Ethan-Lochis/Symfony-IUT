<?php

namespace App\Dto;

use App\Enum\UserGameStatus;

final readonly class ToggleGameResult
{
    public function __construct(
        public bool $inLibrary,
        public ?UserGameStatus $status,
    ) {
    }
}

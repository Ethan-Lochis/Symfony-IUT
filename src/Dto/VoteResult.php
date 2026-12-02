<?php

namespace App\Dto;

final readonly class VoteResult
{
    public function __construct(
        public bool $isUpvoted,
        public int $upvotesCount,
    ) {
    }
}

<?php

namespace App\Services\Campaign;

final readonly class GeneratedToken
{
    public function __construct(
        public string $plain,
        public string $hash,
    ) {
    }
}

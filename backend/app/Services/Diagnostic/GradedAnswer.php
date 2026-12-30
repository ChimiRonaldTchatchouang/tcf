<?php

namespace App\Services\Diagnostic;

final readonly class GradedAnswer
{
    public function __construct(
        public string $ref,
        public string $level,
        public bool $correct,
        public string $answer,
    ) {}
}

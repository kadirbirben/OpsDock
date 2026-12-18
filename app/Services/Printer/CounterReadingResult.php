<?php

namespace App\Services\Printer;

class CounterReadingResult
{
    public function __construct(
        public bool $success,
        public ?string $serial = null,
        public ?int $bwCounter = null,
        public ?int $colorCounter = null,
        public ?string $errorMessage = null,
        public int $durationMs = 0,
        public ?string $modelName = null,
    ) {}

    public static function success(
        string $serial,
        int $bwCounter,
        ?int $colorCounter = null,
        int $durationMs = 0,
        ?string $modelName = null
    ): self {
        return new self(
            success: true,
            serial: $serial,
            bwCounter: $bwCounter,
            colorCounter: $colorCounter,
            durationMs: $durationMs,
            modelName: $modelName
        );
    }

    public static function failure(string $errorMessage, int $durationMs = 0, ?string $serial = null): self
    {
        return new self(
            success: false,
            serial: $serial,
            errorMessage: $errorMessage,
            durationMs: $durationMs
        );
    }
}

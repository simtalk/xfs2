<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class Logger
{
    private string $channel = 'xhs-tracer';

    public function info(string $message, array $context = []): void
    {
        Log::channel($this->channel)->info($message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        Log::channel($this->channel)->warning($message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        Log::channel($this->channel)->error($message, $context);
    }

    public function debug(string $message, array $context = []): void
    {
        Log::channel($this->channel)->debug($message, $context);
    }
}
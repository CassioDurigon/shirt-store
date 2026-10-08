<?php

use Monolog\Handler\StreamHandler;

return ['default' => 'daily', 'channels' => ['daily' => ['driver' => 'daily', 'path' => storage_path('logs/laravel.log'), 'level' => env('LOG_LEVEL', 'warning'), 'days' => 7, 'replace_placeholders' => true], 'stderr' => ['driver' => 'monolog', 'handler' => StreamHandler::class, 'with' => ['stream' => 'php://stderr']]]];

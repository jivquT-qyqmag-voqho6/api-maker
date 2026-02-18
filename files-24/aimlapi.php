<?php
declare(strict_types=1);

/**
 * AIML API Generator — Laravel Configuration
 *
 * Publish this file with:
 *   php artisan vendor:publish --tag=aimlapi-config
 *
 * Or add these values directly to your .env file.
 */
return [

    /*
    |--------------------------------------------------------------------------
    | AIML API Key
    |--------------------------------------------------------------------------
    | Your AIML API key. Get one at https://aimlapi.com
    | Set AIMLAPI_KEY in your .env file.
    */
    'key' => env('AIMLAPI_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Default Generation Model
    |--------------------------------------------------------------------------
    | The AI model used for code generation. You can override per-command
    | with --model=<model-id>
    |
    | Recommended models for code generation:
    |   - gpt-4o                          (fast, excellent quality)
    |   - claude-3-5-sonnet-20241022      (best for complex code)
    |   - deepseek-chat                   (great value)
    |   - meta-llama/Llama-3.1-70B-Instruct-Turbo
    */
    'model' => env('AIMLAPI_MODEL', 'gpt-4o'),

    /*
    |--------------------------------------------------------------------------
    | Output Directory
    |--------------------------------------------------------------------------
    | Where generated files are placed, relative to the Laravel app/ directory.
    */
    'output_dir' => env('AIMLAPI_OUTPUT_DIR', 'AimlApi/Generated'),

    /*
    |--------------------------------------------------------------------------
    | History Directory
    |--------------------------------------------------------------------------
    | Where generation history snapshots are stored.
    */
    'history_dir' => env('AIMLAPI_HISTORY_DIR', 'storage/aimlapi/history'),

    /*
    |--------------------------------------------------------------------------
    | API Response Format
    |--------------------------------------------------------------------------
    | "json-api"  — JSON:API (https://jsonapi.org) format
    | "rest"      — Standard REST JSON responses
    */
    'format' => env('AIMLAPI_FORMAT', 'json-api'),

    /*
    |--------------------------------------------------------------------------
    | HTTP Timeout
    |--------------------------------------------------------------------------
    | Seconds to wait for the AIML API to respond. Large files may need more.
    */
    'timeout' => env('AIMLAPI_TIMEOUT', 120),

    /*
    |--------------------------------------------------------------------------
    | Temperature
    |--------------------------------------------------------------------------
    | AI creativity level (0.0 = deterministic, 1.0 = more creative).
    | Lower values recommended for code generation (0.1–0.2).
    */
    'temperature' => env('AIMLAPI_TEMPERATURE', 0.15),

];

<?php
namespace AimlApi\Controllers;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

abstract class BaseCommand extends Command
{
    /**
     * AIML API base URL
     */
    protected const AIML_API_URL = 'https://api.aimlapi.com/v1/chat/completions';

    /**
     * Default model to use for code generation
     */
    protected const DEFAULT_MODEL = 'gpt-4o';

    /**
     * History directory for tracking generated files
     */
    protected const HISTORY_DIR = 'storage/aimlapi/history';

    /**
     * Generated code output directory
     */
    protected const OUTPUT_DIR = 'app/AimlApi/Generated';

    /**
     * API key loaded from config/env
     *
     * @var string|null
     */
    protected ?string $apiKey = null;

    /**
     * History log entries
     *
     * @var array
     */
    protected array $historyLog = [];

    /**
     * Initialize the base command
     */
    public function __construct()
    {
        parent::__construct();
        $this->apiKey = config('aimlapi.key') ?? env('AIMLAPI_KEY');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Core AI Call
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Send a prompt to AIML API and get back generated text.
     *
     * @param  string $prompt      The full prompt to send
     * @param  string $model       Model to use (default: gpt-4o)
     * @param  float  $temperature Creativity level (0.0–1.0)
     * @return string              The generated text
     * @throws \RuntimeException   If the API call fails
     */
    protected function callAimlApi(
        string $prompt,
        string $model = self::DEFAULT_MODEL,
        float  $temperature = 0.2
    ): string {
        if (empty($this->apiKey)) {
            throw new \RuntimeException(
                "AIML API key not set.\n" .
                "Add AIMLAPI_KEY=your_key to your .env file, or set aimlapi.key in config/aimlapi.php"
            );
        }

        $response = Http::withToken($this->apiKey)
            ->timeout(120)
            ->post(self::AIML_API_URL, [
                'model'       => $model,
                'temperature' => $temperature,
                'max_tokens'  => 4096,
                'messages'    => [
                    [
                        'role'    => 'system',
                        'content' => $this->getSystemPrompt(),
                    ],
                    [
                        'role'    => 'user',
                        'content' => $prompt,
                    ],
                ],
            ]);

        if ($response->failed()) {
            $error = $response->json('error.message') ?? $response->body();
            throw new \RuntimeException("AIML API Error: {$error}");
        }

        return $response->json('choices.0.message.content') ?? '';
    }

    /**
     * System prompt that tells the AI how to behave as a code generator.
     */
    protected function getSystemPrompt(): string
    {
        return <<<PROMPT
You are an expert PHP/Laravel API code generator.
You generate clean, production-ready Laravel code following best practices.
- Use strict typing (declare(strict_types=1))
- Follow PSR-12 coding standards
- Generate proper PHPDoc blocks
- Use Laravel conventions (Eloquent, Form Requests, Resource classes, Routes)
- Output ONLY raw PHP code, no markdown fences, no explanation
- Always include proper namespace declarations
PROMPT;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // File Helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Parse a YAML input file and return its contents as an array.
     *
     * @param  string $filePath  Path to YAML file
     * @return array             Parsed YAML data
     * @throws \RuntimeException If file doesn't exist or can't be parsed
     */
    protected function parseInputFile(string $filePath): array
    {
        if (!File::exists($filePath)) {
            throw new \RuntimeException("Input file not found: {$filePath}");
        }

        $contents = File::get($filePath);
        $data     = yaml_parse($contents);

        if ($data === false) {
            throw new \RuntimeException("Failed to parse YAML file: {$filePath}");
        }

        return $data;
    }

    /**
     * Write generated code to an output file, creating directories as needed.
     *
     * @param  string $relativePath  Path relative to OUTPUT_DIR
     * @param  string $content       File contents to write
     * @param  bool   $overwrite     Whether to overwrite existing files
     * @return bool                  True if file was written, false if skipped
     */
    protected function writeGeneratedFile(
        string $relativePath,
        string $content,
        bool   $overwrite = false
    ): bool {
        $fullPath = base_path(self::OUTPUT_DIR . '/' . $relativePath);
        $dir      = dirname($fullPath);

        if (!File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        if (File::exists($fullPath) && !$overwrite) {
            $this->warn("  ⚠  Skipping (already exists): {$relativePath}");
            $this->warn("     Use --regenerate to overwrite.");
            return false;
        }

        File::put($fullPath, $content);
        $this->info("  ✓  Generated: {$relativePath}");
        return true;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // History
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Save a history snapshot of all generated files.
     *
     * @param  string $inputFile  The input YAML file used for generation
     * @param  array  $files      List of generated file paths
     */
    protected function saveHistory(string $inputFile, array $files): void
    {
        $historyDir = base_path(self::HISTORY_DIR);
        if (!File::exists($historyDir)) {
            File::makeDirectory($historyDir, 0755, true);
        }

        $timestamp = now()->format('Y_m_d_His');
        $entry     = [
            'timestamp'  => now()->toIso8601String(),
            'input_file' => $inputFile,
            'files'      => $files,
        ];

        $logFile = "{$historyDir}/history.json";
        $history = File::exists($logFile)
            ? json_decode(File::get($logFile), true) ?? []
            : [];

        $history[] = $entry;
        File::put($logFile, json_encode($history, JSON_PRETTY_PRINT));

        // Also save a snapshot of the input YAML
        $snapshotPath = "{$historyDir}/{$timestamp}_input.yaml";
        File::copy($inputFile, $snapshotPath);
    }

    /**
     * Load history log entries.
     *
     * @return array  All history entries
     */
    protected function loadHistory(): array
    {
        $logFile = base_path(self::HISTORY_DIR . '/history.json');
        if (!File::exists($logFile)) {
            return [];
        }
        return json_decode(File::get($logFile), true) ?? [];
    }

    /**
     * Get the input file from the last rollback/merge history entry.
     *
     * @return string  Path to the last input YAML file
     * @throws \RuntimeException If no history exists
     */
    protected function getRollbackInputFile(): string
    {
        $history = $this->loadHistory();

        if (empty($history)) {
            throw new \RuntimeException(
                "No generation history found. Please provide an inputFile argument."
            );
        }

        $last = end($history);
        return $last['input_file'];
    }

    /**
     * Get a history entry by step (negative index from end) or by timestamp.
     *
     * @param  string $mergeParam  "last", a number, or a timestamp string
     * @return array               The history entry
     * @throws \RuntimeException
     */
    protected function getHistoryEntry(string $mergeParam): array
    {
        $history = $this->loadHistory();

        if (empty($history)) {
            throw new \RuntimeException("No generation history found.");
        }

        if ($mergeParam === 'last') {
            return end($history);
        }

        if (is_numeric($mergeParam)) {
            $steps = (int) $mergeParam;
            $index = count($history) - $steps;
            if ($index < 0 || $index >= count($history)) {
                throw new \RuntimeException(
                    "History step {$steps} out of range. Total entries: " . count($history)
                );
            }
            return $history[$index];
        }

        // Try matching by timestamp prefix
        foreach ($history as $entry) {
            if (str_starts_with($entry['timestamp'], $mergeParam)) {
                return $entry;
            }
        }

        throw new \RuntimeException("History entry not found for: {$mergeParam}");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Display Helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Print a styled section header to the console.
     *
     * @param string $title
     */
    protected function printHeader(string $title): void
    {
        $line = str_repeat('─', 50);
        $this->line('');
        $this->line("<fg=cyan>{$line}</>");
        $this->line("<fg=cyan;options=bold>  {$title}</>");
        $this->line("<fg=cyan>{$line}</>");
        $this->line('');
    }

    /**
     * Print a summary table of generated files.
     *
     * @param array $generated  List of ['file' => ..., 'type' => ..., 'status' => ...]
     */
    protected function printSummary(array $generated): void
    {
        $this->line('');
        $this->printHeader('Generation Summary');
        $this->table(
            ['File', 'Type', 'Status'],
            $generated
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Action Entry Point
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Main generation action — must be implemented by subclasses.
     *
     * @param string|null $inputFile  Path to the YAML input file
     */
    abstract protected function actionIndex(?string $inputFile): void;
}

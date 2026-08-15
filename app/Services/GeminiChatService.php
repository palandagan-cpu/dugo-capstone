<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\HTTP\CURLRequest;

class GeminiChatService
{
    private const TIMEOUT_SECONDS = 15;

    private string $apiKey;
    private string $primaryModel;
    private string $fallbackModel;

    public function __construct()
    {
        $this->apiKey = (string) env("GEMINI_API_KEY");
        $this->primaryModel =
            (string) (env("GEMINI_MODEL") ?: "gemma-4-26b-a4b-it");
        $this->fallbackModel =
            (string) (env("GEMINI_FALLBACK_MODEL") ?: "gemini-3-flash-preview");
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== "";
    }

    /**
     * Send a user message with context. Tries primary model, falls back on failure.
     */
    public function ask(
        string $userMessage,
        string $systemInstruction,
        array $contextChunks = [],
    ): string {
        if (!$this->isConfigured()) {
            return "";
        }

        $contextBlock = $this->buildContextBlock($contextChunks);
        $contents = $this->buildContents($userMessage, $contextBlock);

        // Try primary model first
        $reply = $this->callModel(
            $this->primaryModel,
            $systemInstruction,
            $contents,
        );

        if ($reply !== "") {
            return $reply;
        }

        log_message(
            "info",
            "[GeminiChatService] Primary model '{$this->primaryModel}' failed, trying fallback '{$this->fallbackModel}'",
        );

        // Fallback to secondary model
        return $this->callModel(
            $this->fallbackModel,
            $systemInstruction,
            $contents,
        );
    }

    private function callModel(
        string $model,
        string $systemInstruction,
        array $contents,
    ): string {
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $body = [
            "system_instruction" => [
                "parts" => [["text" => $systemInstruction]],
            ],
            "contents" => $contents,
            "generationConfig" => [
                "temperature" => 0.4,
                "maxOutputTokens" => 2048,
                "thinkingConfig" => [
                    "thinkingLevel" => "MINIMAL",
                ],
            ],
        ];

        try {
            $response = $this->getClient()->request("POST", $endpoint, [
                "headers" => [
                    "Content-Type" => "application/json",
                    "x-goog-api-key" => $this->apiKey,
                ],
                "json" => $body,
                "timeout" => self::TIMEOUT_SECONDS,
            ]);

            $json = json_decode((string) $response->getBody(), true);

            if (!is_array($json)) {
                return "";
            }

            return $this->extractReply($json);
        } catch (\Throwable $e) {
            log_message("error", "[GeminiChatService] {$model} error: {msg}", [
                "msg" => $e->getMessage(),
            ]);

            return "";
        }
    }

    private function getClient(): CURLRequest
    {
        return \Config\Services::curlrequest();
    }

    /**
     * Build the contents array with user message and context.
     *
     * @param list<array{question: string, answer: string, category: string}>|list<string> $contextChunks
     */
    private function buildContents(
        string $userMessage,
        string $contextBlock,
    ): array {
        $userText = $userMessage;

        if ($contextBlock !== "") {
            $userText = "## DUGO Knowledge Context\n{$contextBlock}\n\n## User Question\n{$userMessage}";
        }

        return [
            [
                "role" => "user",
                "parts" => [["text" => $userText]],
            ],
        ];
    }

    /**
     * @param list<array{question: string, answer: string, category: string}> $contextChunks
     */
    private function buildContextBlock(array $contextChunks): string
    {
        if ($contextChunks === []) {
            return "";
        }

        $lines = [];

        foreach ($contextChunks as $chunk) {
            // Support both FAQ arrays and plain strings
            if (isset($chunk["question"], $chunk["answer"])) {
                $lines[] = "- Q: {$chunk["question"]}\n  A: {$chunk["answer"]}";
            } else {
                $lines[] = "- " . (string) $chunk;
            }
        }

        return implode("\n", $lines);
    }

    private function extractReply(array $json): string
    {
        $candidates = $json["candidates"] ?? [];

        if ($candidates === []) {
            return "";
        }

        $parts = $candidates[0]["content"]["parts"] ?? [];

        if ($parts === []) {
            return "";
        }

        // Skip thought/reasoning parts (Gemma 4 returns thoughts first)
        foreach ($parts as $part) {
            if (isset($part["thought"]) && $part["thought"] === true) {
                continue;
            }

            $text = $part["text"] ?? "";

            if ($text !== "") {
                return trim($text);
            }
        }

        // Fallback: return first part text if no non-thought part found
        $text = $parts[0]["text"] ?? "";

        return trim((string) $text);
    }
}
